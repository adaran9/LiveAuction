<?php

namespace App\Services;

use App\Events\AuctionEnded;
use App\Events\BidPlaced;
use App\Interfaces\BidServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use App\Notifications\AuctionResult;
use App\Notifications\AuctionWon;
use App\Notifications\Outbid;
use App\Notifications\PaymentReceived;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BidService implements BidServiceInterface
{
    /** A bid in the last minute pushes the end to one minute after it. */
    private const SNIPING_WINDOW_SECONDS = 60;

    public function __construct(private readonly PaymentServiceInterface $payments) {}

    public function placeBid(int $auctionId, int $userId, int $amount): Bid
    {
        Auction::query()->findOrFail($auctionId);

        $bid = DB::transaction(function () use ($auctionId, $userId, $amount): ?Bid {
            // One conditional write decides the bid; it also locks the auction row until commit,
            // so the bidder_no lookup below is serialized per auction.
            $accepted = $this->open(Auction::query()->whereKey($auctionId), $userId)
                ->whereRaw('? >= CASE WHEN current_price IS NULL THEN starting_price ELSE current_price + min_increment END', [$amount])
                ->where(fn (Builder $q) => $q->whereNull('buy_now_price')->orWhere('buy_now_price', '>', $amount))
                ->whereNotExists(fn (QueryBuilder $q) => $this->leads($q, $userId))
                ->update(['current_price' => $amount, 'updated_at' => now()]);

            if ($accepted === 0) {
                return null;
            }

            // Anti-sniping, still inside the transaction that holds the row lock.
            $soon = now()->addSeconds(self::SNIPING_WINDOW_SECONDS);
            Auction::query()->whereKey($auctionId)->where('ends_at', '<', $soon)->update(['ends_at' => $soon]);

            $bid = $this->record($auctionId, $userId, $amount);
            $auction = Auction::query()->findOrFail($auctionId);

            // The bidder just below this one was leading until now.
            $previousLeader = Bid::query()->where('auction_id', $auctionId)->where('amount', '<', $amount)
                ->orderByDesc('amount')->value('user_id');
            if ($previousLeader !== null && $previousLeader !== $userId) {
                User::query()->find((int) $previousLeader)?->notify(new Outbid($auctionId, $auction->title, $amount));
            }

            BidPlaced::dispatch(
                $auctionId,
                $amount,
                $this->minNextBid($auction),
                $bid->bidder_no,
                Bid::query()->where('auction_id', $auctionId)->count(),
                $auction->ends_at->toIso8601String(),
                $bid->created_at?->toIso8601String() ?? now()->toIso8601String(),
                $this->reserveMet($auction),
            );

            return $bid;
        });

        return $bid ?? throw $this->rejection('amount', Auction::query()->findOrFail($auctionId), $userId, $amount);
    }

    public function buyNow(int $auctionId, int $userId, int $expectedPrice, string $cardNumber, string $destination): int
    {
        $auction = Auction::query()->findOrFail($auctionId);

        // Refuse up front what can't succeed, so a card is not authorized for nothing.
        if (($reason = $this->unavailable($auction, $userId, $expectedPrice)) !== null) {
            throw ValidationException::withMessages(['buy_now' => __($reason)]);
        }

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
        return $query->whereNull('closed_at')->where('ends_at', '>', now())->where('seller_id', '<>', $userId);
    }

    /**
     * Subquery: the user holds the current highest bid.
     */
    private function leads(QueryBuilder $q, int $userId): QueryBuilder
    {
        return $q->selectRaw('1')->from('bids')
            ->whereColumn('bids.auction_id', 'auctions.id')
            ->whereColumn('bids.amount', 'auctions.current_price')
            ->where('bids.user_id', $userId);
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
     * Why the conditional write refused. Read after the fact, so under concurrency
     * the stated minimum can already be stale; the refusal itself is not.
     */
    private function rejection(string $field, Auction $auction, int $userId, ?int $amount): ValidationException
    {
        $leads = $auction->current_price !== null && Bid::query()
            ->where('auction_id', $auction->id)
            ->where('amount', $auction->current_price)
            ->where('user_id', $userId)
            ->exists();

        $dollars = fn (int $cents) => '$'.number_format(intdiv($cents, 100));

        $message = match (true) {
            $auction->closed_at !== null || ! $auction->ends_at->isFuture() => __('This auction has ended.'),
            $auction->seller_id === $userId => __("You can't bid on your own car."),
            $leads => __('You are already the highest bidder.'),
            $amount !== null && $auction->buy_now_price !== null && $amount >= $auction->buy_now_price => __('Use Buy now to get it for :amount.', ['amount' => $dollars($auction->buy_now_price)]),
            default => __('Bid at least :amount.', ['amount' => $dollars($this->minNextBid($auction))]),
        };

        return ValidationException::withMessages([$field => $message]);
    }
}
