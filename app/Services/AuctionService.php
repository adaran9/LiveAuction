<?php

namespace App\Services;

use App\Events\AuctionEnded;
use App\Events\ReserveChanged;
use App\Interfaces\AuctionServiceInterface;
use App\Interfaces\BidServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use App\Models\WatchlistItem;
use App\Notifications\AuctionResult;
use App\Notifications\AuctionWon;
use App\Notifications\WatchedEndingSoon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AuctionService implements AuctionServiceInterface
{
    private const DISK = 'public';

    private const MAX_IMAGES = 12;

    public function __construct(
        private readonly BidServiceInterface $bids,
        private readonly PaymentServiceInterface $payments,
    ) {}

    /**
     * Allowed sorts: column and direction. Price sorts on what buyers see: the bid, else the start.
     */
    private const SORTS = [
        'ending' => ['ends_at', 'asc'],
        'newest' => ['created_at', 'desc'],
        'price_asc' => ['display_price', 'asc'],
        'price_desc' => ['display_price', 'desc'],
        'mileage_asc' => ['mileage_km', 'asc'],
    ];

    public function search(array $filters, int $perPage = 24): LengthAwarePaginator
    {
        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'ending'] ?? self::SORTS['ending'];

        return $this->filtered($filters)
            ->select('*')
            ->selectRaw('COALESCE(current_price, starting_price) AS display_price')
            ->with('cover')
            ->withCount('bids')
            ->withExists(['seller as seller_verified' => fn (Builder $q) => $q->whereNotNull('verified_at')])
            ->orderBy($column, $direction)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Open auctions matching the filters. $except leaves one group out, so that group's
     * option counts show what ticking another option would add (OPENLANE-style facets).
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Auction>
     */
    private function filtered(array $filters, ?string $except = null): Builder
    {
        $use = fn (string $key) => $key !== $except && isset($filters[$key]) ? $filters[$key] : null;

        return Auction::query()
            ->open()
            ->when($use('q'), fn (Builder $q, string $v) => $q->where(function (Builder $q) use ($v) {
                $like = '%'.addcslashes($v, '%_\\').'%';
                $q->where('title', 'like', $like)->orWhere('make', 'like', $like)
                    ->orWhere('model', 'like', $like)->orWhere('variant', 'like', $like);
            }))
            ->when($use('make'), fn (Builder $q, string $v) => $q->where('make', $v))
            ->when($use('model'), fn (Builder $q, string $v) => $q->where('model', $v))
            ->when($use('fuel'), fn (Builder $q, array $v) => $q->whereIn('fuel', $v))
            ->when($use('transmission'), fn (Builder $q, array $v) => $q->whereIn('transmission', $v))
            ->when($use('body_type'), fn (Builder $q, array $v) => $q->whereIn('body_type', $v))
            ->when($use('country'), fn (Builder $q, array $v) => $q->whereIn('country', $v))
            ->when($use('equipment'), function (Builder $q, array $v) {
                foreach ($v as $item) {
                    $q->whereJsonContains('equipment', $item);
                }
            })
            ->when($use('damage'), fn (Builder $q, string $v) => $q->where('damaged', $v === 'any'))
            ->when($use('year_from'), fn (Builder $q, int $v) => $q->where('first_registration', '>=', "{$v}-01-01"))
            ->when($use('year_to'), fn (Builder $q, int $v) => $q->where('first_registration', '<', ($v + 1).'-01-01'))
            ->when($use('mileage_max'), fn (Builder $q, int $v) => $q->where('mileage_km', '<=', $v))
            ->when($use('price_min'), fn (Builder $q, int $v) => $q->whereRaw('COALESCE(current_price, starting_price) >= ?', [$v]))
            ->when($use('price_max'), fn (Builder $q, int $v) => $q->whereRaw('COALESCE(current_price, starting_price) <= ?', [$v]))
            ->when($use('power_min'), fn (Builder $q, int $v) => $q->where('power_kw', '>=', $v))
            ->when($use('power_max'), fn (Builder $q, int $v) => $q->where('power_kw', '<=', $v))
            ->when($use('seats_min'), fn (Builder $q, int $v) => $q->where('seats', '>=', $v))
            ->when($use('focus'), function (Builder $q, array $focus) {
                foreach ($focus as $item) {
                    $this->focus($q, $item);
                }
            });
    }

    /**
     * @param  Builder<Auction>  $q
     */
    private function focus(Builder $q, string $item): void
    {
        match ($item) {
            // Buy now is offered only while bids stay below it.
            'buy_now' => $q->whereNotNull('buy_now_price')->whereRaw('COALESCE(current_price, 0) < buy_now_price'),
            'ending_today' => $q->where('ends_at', '<=', now()->addDay()),
            'no_bids' => $q->whereNull('current_price'),
            'no_reserve' => $q->whereNull('reserve_price'),
            default => null,
        };
    }

    public function facets(array $filters): array
    {
        $make = $filters['make'] ?? null;
        $values = fn (string $column, ?string $make = null) => Auction::query()->open()
            ->when($make, fn (Builder $q, string $v) => $q->where('make', $v))
            ->distinct()->orderBy($column)->pluck($column)->map(fn ($v) => (string) $v)->all();

        $count = fn (string $column) => $this->filtered($filters, $column)
            ->whereNotNull($column)->groupBy($column)->orderBy($column)
            ->select("{$column} as value")->selectRaw('count(*) as total')->pluck('total', 'value')
            ->map(fn ($n) => (int) $n)->all();

        $focus = [];
        foreach (['buy_now', 'ending_today', 'no_bids', 'no_reserve'] as $item) {
            $query = $this->filtered($filters, 'focus');
            $this->focus($query, $item);
            $focus[$item] = $query->count();
        }

        return [
            'makes' => array_values($values('make')),
            'models' => is_string($make) ? array_values($values('model', $make)) : [],
            'counts' => [
                'fuel' => $count('fuel'),
                'transmission' => $count('transmission'),
                'body_type' => $count('body_type'),
                'country' => $count('country'),
                'focus' => $focus,
            ],
        ];
    }

    public function featured(int $limit = 6): array
    {
        return [
            'endingSoon' => $this->openRows('ends_at', 'asc', $limit),
            'newest' => $this->openRows('created_at', 'desc', $limit),
        ];
    }

    /**
     * @param  'asc'|'desc'  $direction
     * @return Collection<int, Auction>
     */
    private function openRows(string $column, string $direction, int $limit): Collection
    {
        return Auction::query()->open()->with('cover')->withCount('bids')
            ->withExists(['seller as seller_verified' => fn (Builder $q) => $q->whereNotNull('verified_at')])
            ->orderBy($column, $direction)->orderBy('id')->limit($limit)->get();
    }

    public function find(int $id): Auction
    {
        return Auction::query()->with(['images', 'damages', 'seller:id,name,blocked_at,verified_at'])->findOrFail($id);
    }

    public function forViewer(int $id, ?int $userId): Auction
    {
        $auction = $this->find($id);

        // Hidden by an admin or from a blocked seller: only the seller and admins can open it.
        $unlisted = $auction->hidden_at !== null || $auction->seller?->blocked_at !== null;
        if ($unlisted && $auction->seller_id !== $userId && ! User::query()->whereKey($userId)->where('is_admin', true)->exists()) {
            throw (new ModelNotFoundException)->setModel(Auction::class, [$id]);
        }

        if ($userId === null) {
            $auction->makeHidden('vin');
        } elseif ($auction->seller_id === $userId) {
            $auction->makeVisible('reserve_price');
        }

        return $auction;
    }

    public function findForSeller(int $id, int $sellerId): Auction
    {
        $auction = $this->find($id)->makeVisible('reserve_price');

        if ($auction->seller_id !== $sellerId) {
            throw new AuthorizationException;
        }

        if (! $this->isEditable($auction)) {
            throw $this->locked();
        }

        return $auction;
    }

    public function viewer(Auction $auction, ?int $userId): array
    {
        $isSeller = $userId !== null && $auction->seller_id === $userId;

        return [
            'canEdit' => $isSeller && $this->isEditable($auction),
            'isSeller' => $isSeller,
            'isWinner' => $userId !== null && $auction->winner_id === $userId,
            'ended' => $auction->closed_at !== null || ! $auction->ends_at->isFuture(),
        ];
    }

    public function create(int $sellerId, array $data, array $images): Auction
    {
        $paths = [];

        try {
            return DB::transaction(function () use ($sellerId, $data, $images, &$paths) {
                $damages = Arr::pull($data, 'damages') ?? [];
                $auction = Auction::create([...$data, 'seller_id' => $sellerId, 'title' => $this->title($data)]);
                $auction->damages()->createMany($damages);
                $this->storeImages($auction, $images, 0, $paths);

                return $auction->load('images');
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($paths);

            throw $e;
        }
    }

    public function update(int $id, int $sellerId, array $data, array $newImages, array $removeImageIds): Auction
    {
        $auction = $this->findForSeller($id, $sellerId);
        $removed = $auction->images->whereIn('id', $removeImageIds);
        $total = $auction->images->count() - $removed->count() + count($newImages);

        if ($total < 1 || $total > self::MAX_IMAGES) {
            throw ValidationException::withMessages(['images' => __('An auction needs between 1 and :max photos.', ['max' => self::MAX_IMAGES])]);
        }

        $paths = [];

        try {
            DB::transaction(function () use ($auction, $data, $newImages, $removed, &$paths) {
                $damages = Arr::pull($data, 'damages') ?? [];
                // Conditional write: a bid placed after the check above still blocks the change.
                $changed = $this->editable(Auction::query()->whereKey($auction->id))
                    ->update([...$data, 'title' => $this->title($data), 'updated_at' => now()]);

                if ($changed === 0) {
                    throw $this->locked();
                }

                $auction->damages()->delete();
                $auction->damages()->createMany($damages);

                $auction->images()->whereKey($removed->modelKeys())->delete();
                $next = (int) $auction->images->max('position') + ($auction->images->isEmpty() ? 0 : 1);
                $this->storeImages($auction, $newImages, $next, $paths);
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($paths);

            throw $e;
        }

        Storage::disk(self::DISK)->delete($removed->pluck('path')->all());

        return $this->find($auction->id);
    }

    public function lowerReserve(int $id, int $sellerId, ?int $reserve): void
    {
        $auction = $this->find($id)->makeVisible('reserve_price');

        if ($auction->seller_id !== $sellerId) {
            throw new AuthorizationException;
        }

        $fail = fn (string $message) => ValidationException::withMessages(['reserve_price' => __($message)]);

        if ($auction->closed_at !== null || ! $auction->ends_at->isFuture()) {
            throw $fail('This auction has ended.');
        }
        if ($auction->reserve_price === null || ($reserve !== null && $reserve >= $auction->reserve_price)) {
            throw $fail('The new reserve must be lower than the current one.');
        }
        if ($reserve !== null && $reserve < $auction->starting_price) {
            throw $fail('The reserve cannot be lower than the starting price.');
        }

        DB::transaction(function () use ($id, $reserve, $fail): void {
            // Guarded: still open and still higher, so a close or a second request can't race it.
            $lowered = Auction::query()->whereKey($id)->whereNull('closed_at')->where('ends_at', '>', now())
                ->whereNotNull('reserve_price')
                ->when($reserve !== null, fn (Builder $q) => $q->where('reserve_price', '>', $reserve))
                ->update(['reserve_price' => $reserve, 'updated_at' => now()]);

            if ($lowered === 0) {
                throw $fail('This auction has ended.');
            }

            ReserveChanged::dispatch($id, $this->bids->reserveMet(Auction::query()->findOrFail($id)));
        });
    }

    public function delete(int $id, int $sellerId): void
    {
        $auction = $this->findForSeller($id, $sellerId);
        $paths = $auction->images->pluck('path')->all();

        // Image rows go with the auction (cascade); files are removed only after the rows are gone.
        if ($this->editable(Auction::query()->whereKey($auction->id))->delete() === 0) {
            throw $this->locked();
        }

        Storage::disk(self::DISK)->delete($paths);
    }

    public function close(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            // Guarded write first: a bid that extended ends_at, or another closer, makes this a no-op.
            // From here the row is locked and bids are refused by their closed_at guard.
            $closed = Auction::query()->whereKey($id)
                ->whereNull('closed_at')
                ->where('ends_at', '<=', now())
                ->update(['closed_at' => now(), 'updated_at' => now()]);

            if ($closed === 0) {
                return false;
            }

            $auction = Auction::query()->findOrFail($id);
            $reserveMet = $this->bids->reserveMet($auction);
            $sold = $auction->current_price !== null && $reserveMet !== false;

            if ($sold) {
                $winnerId = $auction->leader_id ?? Bid::query()->where('auction_id', $id)->where('amount', $auction->current_price)->value('user_id');
                Auction::query()->whereKey($id)->update(['winner_id' => $winnerId]);
                if ($winnerId !== null) {
                    $this->payments->openFor($id, (int) $winnerId, (int) $auction->current_price);
                }
                User::query()->find((int) $winnerId)?->notify(new AuctionWon($id, $auction->title, (int) $auction->current_price));
            }

            $auction->seller?->notify(new AuctionResult($id, $auction->title, $sold ? $auction->current_price : null));

            AuctionEnded::dispatch($id, $auction->current_price, $sold, $reserveMet);

            return true;
        });
    }

    public function closeExpired(): int
    {
        $closed = 0;

        Auction::query()->whereNull('closed_at')->where('ends_at', '<=', now())->select('id')
            ->chunkById(100, function ($auctions) use (&$closed) {
                foreach ($auctions as $auction) {
                    $closed += (int) $this->close($auction->id);
                }
            });

        return $closed;
    }

    public function remindEndingSoon(int $minutes = 15): int
    {
        $reminded = 0;

        Auction::query()
            ->whereNull('closed_at')
            ->whereNull('ending_soon_notified_at')
            ->where('ends_at', '>', now())
            ->where('ends_at', '<=', now()->addMinutes($minutes))
            ->select(['id', 'title'])
            ->chunkById(100, function ($auctions) use (&$reminded) {
                foreach ($auctions as $auction) {
                    // Claim first, so overlapping runs never remind twice.
                    $claimed = Auction::query()->whereKey($auction->id)->whereNull('ending_soon_notified_at')
                        ->update(['ending_soon_notified_at' => now()]);

                    if ($claimed === 0) {
                        continue;
                    }

                    $watchers = User::query()->whereIn('id', WatchlistItem::query()->where('auction_id', $auction->id)->select('user_id'))->get();
                    Notification::send($watchers, new WatchedEndingSoon($auction->id, $auction->title));
                    $reminded++;
                }
            });

        return $reminded;
    }

    public function stats(): array
    {
        $next = Auction::query()->open()->orderBy('ends_at')->value('ends_at');

        return [
            'live' => Auction::query()->open()->count(),
            'bidsToday' => Bid::query()->where('created_at', '>=', now()->subDay())->count(),
            'nextEndsAt' => $next === null ? null : Carbon::parse($next)->toIso8601String(),
        ];
    }

    public function recentlySold(int $limit = 6): array
    {
        $rows = Auction::query()
            ->whereNotNull('closed_at')
            ->whereNotNull('winner_id')
            ->with('cover')
            ->latest('closed_at')
            ->limit($limit)
            ->get()
            ->map(fn (Auction $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'price' => (int) $a->current_price,
                'cover' => $a->cover?->url,
                'closed_at' => (string) $a->closed_at?->toIso8601String(),
            ])->all();

        return array_values($rows);
    }

    public function endingNext(): ?Auction
    {
        return Auction::query()->open()->with('cover')->withCount('bids')->orderBy('ends_at')->first();
    }

    private function isEditable(Auction $auction): bool
    {
        return $auction->current_price === null && $auction->closed_at === null && $auction->ends_at->isFuture();
    }

    /**
     * @param  Builder<Auction>  $query
     * @return Builder<Auction>
     */
    private function editable(Builder $query): Builder
    {
        return $query->whereNull('current_price')->whereNull('closed_at')->where('ends_at', '>', now());
    }

    private function locked(): ValidationException
    {
        return ValidationException::withMessages([
            'auction' => __('This auction has bids or has ended, so it can no longer be changed.'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function title(array $data): string
    {
        $title = trim((string) ($data['title'] ?? ''));

        if ($title !== '') {
            return $title;
        }

        return implode(' ', array_filter([$data['make'] ?? null, $data['model'] ?? null, $data['variant'] ?? null]));
    }

    /**
     * @param  list<UploadedFile>  $images
     * @param  list<string>  $paths  stored paths, collected so a failure can clean them up
     */
    private function storeImages(Auction $auction, array $images, int $start, array &$paths): void
    {
        foreach ($images as $i => $file) {
            $path = $file->store("auctions/{$auction->id}", self::DISK);

            if ($path === false) {
                throw new RuntimeException('Could not store an auction image.');
            }

            $paths[] = $path;
            $auction->images()->create(['path' => $path, 'position' => $start + $i]);
        }
    }
}
