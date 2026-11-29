<?php

namespace App\Services;

use App\Interfaces\AuctionServiceInterface;
use App\Models\Auction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AuctionService implements AuctionServiceInterface
{
    private const DISK = 'public';

    private const MAX_IMAGES = 12;

    public function list(int $perPage = 24): LengthAwarePaginator
    {
        return Auction::query()->with('images')->latest()->paginate($perPage);
    }

    public function find(int $id): Auction
    {
        return Auction::query()->with(['images', 'seller:id,name'])->findOrFail($id);
    }

    public function findForSeller(int $id, int $sellerId): Auction
    {
        $auction = $this->find($id);

        if ($auction->seller_id !== $sellerId) {
            throw new AuthorizationException;
        }

        if (! $this->isEditable($auction)) {
            throw $this->locked();
        }

        return $auction;
    }

    public function canEdit(Auction $auction, ?int $userId): bool
    {
        return $userId !== null && $auction->seller_id === $userId && $this->isEditable($auction);
    }

    public function create(int $sellerId, array $data, array $images): Auction
    {
        $paths = [];

        try {
            return DB::transaction(function () use ($sellerId, $data, $images, &$paths) {
                $auction = Auction::create([...$data, 'seller_id' => $sellerId, 'title' => $this->title($data)]);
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
                // Conditional write: a bid placed after the check above still blocks the change.
                $changed = $this->editable(Auction::query()->whereKey($auction->id))
                    ->update([...$data, 'title' => $this->title($data), 'updated_at' => now()]);

                if ($changed === 0) {
                    throw $this->locked();
                }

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

    private function isEditable(Auction $auction): bool
    {
        return $auction->current_price === null && $auction->ends_at->isFuture();
    }

    /**
     * @param  Builder<Auction>  $query
     * @return Builder<Auction>
     */
    private function editable(Builder $query): Builder
    {
        return $query->whereNull('current_price')->where('ends_at', '>', now());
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
