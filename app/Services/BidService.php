<?php

namespace App\Services;

use App\Events\AuctionEnded;
use App\Events\BidPlaced;
use App\Interfaces\BidServiceInterface;
use App\Interfaces\BillingServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\MaxBid;
use App\Models\User;
use App\Notifications\AuctionResult;
use App\Notifications\AuctionWon;
use App\Notifications\Outbid;
use App\Notifications\PaymentReceived;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BidService implements BidServiceInterface
{
    /** A bid in the last minute pushes the end to one minute after it. */
    private const SNIPING_WINDOW_SECONDS = 60;

    public function __construct(
        private readonly PaymentServiceInterface $payments,
        private readonly BillingServiceInterface $billing,
    ) {}

    public function placeBid(int $auctionId, int $userId, int $amount): array
    {
        $auction = Auction::query()->findOrFail($auctionId);

        // Cheap refusals first, so the guarantee is never held for a bid that can't happen.
        if ($auction->closed_at !== null || ! $auction->ends_at->isFuture() || $auction->seller_id === $userId || $auction->hidden_at !== null) {
            throw $this->rejection('amount', $auction, $userId, $amount);
        }

        // Card on file, not blocked by overdue payments; holds the account guarantee on the first bid.
        // Outside the transaction: a gateway call must not hold the auction lock.
        $this->billing->ensureCanBid($userId, $amount, 'amount');

        $result = DB::transaction(function () use ($auctionId, $userId, $amount): ?array {
            // First statement: a guarded write that always changes the row. It decides "open and not
            // the seller" and takes the auction lock until commit, so everything below is serialized.
            $locked = $this->open(Auction::query()->whereKey($auctionId), $userId)
                ->update(['bid_seq' => DB::raw('bid_seq + 1')]);

            if ($locked === 0) {
                return null;
            }

            $auction = Auction::query()->findOrFail($auctionId);
            $this->adoptLegacyLeader($auction);
            $mine = MaxBid::query()->where('auction_id', $auctionId)->where('user_id', $userId)->first();
            $leading = $auction->leader_id === $userId;

            $error = match (true) {
                $auction->buy_now_price !== null && $amount >= $auction->buy_now_price => __('Use Buy now to get it for :amount.', ['amount' => $this->dollars($auction->buy_now_price)]),
                $leading && $mine !== null && $amount <= $mine->amount => __('Your maximum is already :amount.', ['amount' => $this->dollars($mine->amount)]),
                ! $leading && $amount < $this->minNextBid($auction) => __('Bid at least :amount.', ['amount' => $this->dollars($this->minNextBid($auction))]),
                default => null,
            };

            if ($error !== null) {
                throw ValidationException::withMessages(['amount' => $error]);
            }

            MaxBid::query()->updateOrCreate(
                ['auction_id' => $auctionId, 'user_id' => $userId],
                ['amount' => $amount, 'set_at' => now()],
            );

            return $this->reprice($auction);
        });

        if ($result === null) {
            throw $this->rejection('amount', Auction::query()->findOrFail($auctionId), $userId, $amount);
        }

        return ['price' => $result['price'], 'leading' => $result['leader'] === $userId];
    }

    /**
     * Proxy pricing under the auction lock (eBay rules): the highest maximum leads (equal → set
     * earlier); the price is one increment above the runner-up's maximum, capped by the leader's,
     * raised to the reserve when the leader's maximum covers it (else to that maximum), never lower
     * than before. Records the visible bids, extends the end, tells the overtaken leader.
     *
     * @return array{price: int, leader: int}
     */
    private function reprice(Auction $auction): array
    {
        $maxima = MaxBid::query()->where('auction_id', $auction->id)->orderByDesc('amount')->orderBy('set_at')->orderBy('id')->limit(2)->get();
        /** @var MaxBid $leader */
        $leader = $maxima[0];
        $second = $maxima[1] ?? null;
        $before = $auction->current_price;

        $price = $second === null ? $auction->starting_price : min($leader->amount, $second->amount + $auction->min_increment);
        if ($auction->reserve_price !== null) {
            $price = max($price, min($leader->amount, $auction->reserve_price));
        }
        $price = max($price, $before ?? 0);

        $changed = $price !== $before || $leader->user_id !== $auction->leader_id;
        if (! $changed) {
            return ['price' => $price, 'leader' => $leader->user_id];
        }

        // The runner-up was bid up to their maximum on the way (skipped when it equals the price: one row per amount).
        $rows = [];
        if ($second !== null && $second->amount > ($before ?? -1) && $second->amount < $price) {
            $rows[] = $this->record($auction->id, $second->user_id, $second->amount);
        }
        if ($price !== $before) {
            $rows[] = $this->record($auction->id, $leader->user_id, $price);
        }

        Auction::query()->whereKey($auction->id)->update(['current_price' => $price, 'leader_id' => $leader->user_id, 'updated_at' => now()]);

        // Anti-sniping, still under the lock.
        $soon = now()->addSeconds(self::SNIPING_WINDOW_SECONDS);
        Auction::query()->whereKey($auction->id)->where('ends_at', '<', $soon)->update(['ends_at' => $soon]);

        if ($auction->leader_id !== null && $auction->leader_id !== $leader->user_id) {
            User::query()->find($auction->leader_id)?->notify(new Outbid($auction->id, $auction->title, $price));
        }

        $fresh = Auction::query()->findOrFail($auction->id);
        BidPlaced::dispatch(
            $auction->id,
            $price,
            $this->minNextBid($fresh),
            (int) Bid::query()->where('auction_id', $auction->id)->where('user_id', $leader->user_id)->value('bidder_no'),
            Bid::query()->where('auction_id', $auction->id)->count(),
            $fresh->ends_at->toIso8601String(),
            now()->toIso8601String(),
            $this->reserveMet($fresh),
            array_map(fn (Bid $b) => ['amount' => $b->amount, 'bidder_no' => $b->bidder_no, 'created_at' => $b->created_at?->toIso8601String()], $rows),
        );

        return ['price' => $price, 'leader' => $leader->user_id];
    }

    /**
     * Auctions bid on before proxy bidding: the current leader's bid becomes their maximum.
     */
    private function adoptLegacyLeader(Auction $auction): void
    {
        if ($auction->current_price === null) {
            return;
        }

        $leaderId = $auction->leader_id ?? Bid::query()->where('auction_id', $auction->id)->where('amount', $auction->current_price)->value('user_id');
        if ($leaderId === null) {
            return;
        }

        if ($auction->leader_id === null) {
            Auction::query()->whereKey($auction->id)->update(['leader_id' => $leaderId]);
            $auction->leader_id = (int) $leaderId;
        }

        MaxBid::query()->firstOrCreate(
            ['auction_id' => $auction->id, 'user_id' => $leaderId],
            ['amount' => $auction->current_price, 'set_at' => now()->subYears(10)],
        );
    }

    private function dollars(int $cents): string
    {
        return '$'.number_format(intdiv($cents, 100));
    }

    public function buyNow(int $auctionId, int $userId, int $expectedPrice, string $cardNumber, string $destination): int
    {
        $auction = Auction::query()->findOrFail($auctionId);

        // Refuse up front what can't succeed, so a card is not authorized for nothing.
        if (($reason = $this->unavailable($auction, $userId, $expectedPrice)) !== null) {
            throw ValidationException::withMessages(['buy_now' => __($reason)]);
        }

        $this->billing->ensureCanBuy($userId, 'buy_now');

        // Simulated authorization, outside the transaction (a real gateway call must not hold the row lock).
        // A decline throws here and nothing changes: the auction keeps running.
        $reference = $this->payments->authorize($cardNumber);

        $paymentId = DB::transaction(function () use ($auctionId, $userId, $expectedPrice, $reference, $destination): ?int {
            // Bids always stay below the buy-now price (placeBid), so the purchase can't collide with one.
            // First paid buyer wins; a second one gets 0 rows and its authorization is simply voided.
            $bought = $this->open(Auction::query()->whereKey($auctionId), $userId)
                ->where('buy_now_price', $expectedPrice)
                ->update([
                    'current_price' => DB::raw('buy_now_price'),
                    'ends_at' => now(),
                    'closed_at' => now(),
                    'winner_id' => $userId,
                    'updated_at' => now(),
                ]);

            if ($bought === 0) {
                return null;
            }

            $auction = Auction::query()->findOrFail($auctionId);
            $price = (int) $auction->current_price;
            $this->record($auctionId, $userId, $price);
            $paymentId = $this->payments->recordPaid($auctionId, $userId, $price, $reference, $destination);

            AuctionEnded::dispatch($auctionId, $price, true, $this->reserveMet($auction) ?? true);

            // Notifications after commit: a failing notification must not undo a paid purchase.
            DB::afterCommit(function () use ($auction, $userId, $price): void {
                User::query()->find($userId)?->notify(new AuctionWon($auction->id, $auction->title, $price));
                $auction->seller?->notify(new AuctionResult($auction->id, $auction->title, $price));
                $auction->seller?->notify(new PaymentReceived($auction->id, $auction->title, $price));
            });

            return $paymentId;
        });

        if ($paymentId === null) {
            $auction = Auction::query()->findOrFail($auctionId);
            throw ValidationException::withMessages(['buy_now' => __($this->unavailable($auction, $userId, $expectedPrice) ?? 'Buy now is not available for this car.')]);
        }

        return $paymentId;
    }

    public function checkout(int $auctionId, int $userId): array
    {
        $auction = Auction::query()->with('cover')->findOrFail($auctionId);

        return [
            'auction' => [
                'id' => $auction->id,
                'title' => $auction->title,
                'cover' => $auction->cover?->url,
                'buy_now_price' => $auction->buy_now_price,
                'country' => $auction->country,
            ],
            'unavailable' => $this->unavailable($auction, $userId, $auction->buy_now_price),
        ];
    }

    /**
     * Why this user can't buy the car now at $expectedPrice (an untranslated message key), or null when they can.
     */
    private function unavailable(Auction $auction, int $userId, ?int $expectedPrice): ?string
    {
        return match (true) {
            $auction->closed_at !== null || ! $auction->ends_at->isFuture() => 'This auction has ended.',
            $auction->seller_id === $userId => "You can't bid on your own car.",
            $auction->buy_now_price === null => 'Buy now is not available for this car.',
            $auction->buy_now_price !== $expectedPrice => 'The buy-now price changed. Check the new price.',
            default => null,
        };
    }

    public function minNextBid(Auction $auction): int
    {
        return $auction->current_price === null ? $auction->starting_price : $auction->current_price + $auction->min_increment;
    }

    public function reserveMet(Auction $auction): ?bool
    {
        if ($auction->reserve_price === null) {
            return null;
        }

        return $auction->current_price !== null && $auction->current_price >= $auction->reserve_price;
    }

    public function pageState(Auction $auction, ?int $userId): array
    {
        $bids = Bid::query()->where('auction_id', $auction->id);
        $myBidderNo = $userId === null ? null : (clone $bids)->where('user_id', $userId)->value('bidder_no');

        $recent = (clone $bids)->orderByDesc('amount')->limit(20)->get(['amount', 'bidder_no', 'created_at'])
            ->map(fn (Bid $bid) => [
                'amount' => $bid->amount,
                'bidder_no' => $bid->bidder_no,
                'created_at' => $bid->created_at?->toIso8601String(),
            ])->all();

        return [
            'bids' => array_values($recent),
            'bidCount' => (clone $bids)->count(),
            'minNextBid' => $this->minNextBid($auction),
            'myBidderNo' => $myBidderNo === null ? null : (int) $myBidderNo,
            // Only the viewer's own maximum, never anyone else's.
            'myMax' => $userId === null ? null : MaxBid::query()->where('auction_id', $auction->id)->where('user_id', $userId)->value('amount'),
            'reserveMet' => $this->reserveMet($auction),
        ];
    }

    /**
     * Still taking bids: not closed, not past its end, and the user is not the seller.
     *
     * @param  Builder<Auction>  $query
     * @return Builder<Auction>
     */
    private function open(Builder $query, int $userId): Builder
    {
        return $query->listed()->whereNull('closed_at')->where('ends_at', '>', now())->where('seller_id', '<>', $userId);
    }

    /**
     * Insert the bid row, reusing the user's label on this auction or taking the next one.
     * Runs inside the transaction that holds the auction row lock.
     */
    private function record(int $auctionId, int $userId, int $amount): Bid
    {
        $bids = Bid::query()->where('auction_id', $auctionId);
        $bidderNo = (clone $bids)->where('user_id', $userId)->value('bidder_no')
            ?? ((int) (clone $bids)->max('bidder_no')) + 1;

        return Bid::create(['auction_id' => $auctionId, 'user_id' => $userId, 'bidder_no' => (int) $bidderNo, 'amount' => $amount]);
    }

    /**
     * Why the locking write refused: the auction is over or this is the seller.
     */
    private function rejection(string $field, Auction $auction, int $userId, ?int $amount): ValidationException
    {
        $message = match (true) {
            $auction->closed_at !== null || ! $auction->ends_at->isFuture() => __('This auction has ended.'),
            $auction->seller_id === $userId => __("You can't bid on your own car."),
            $auction->hidden_at !== null => __('This listing is not available.'),
            default => __('Bid at least :amount.', ['amount' => $this->dollars($this->minNextBid($auction))]),
        };

        return ValidationException::withMessages([$field => $message]);
    }
}
