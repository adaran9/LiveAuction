<?php

namespace App\Services;

use App\Events\BidPlaced;
use App\Interfaces\BidServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BidService implements BidServiceInterface
{
    public function placeBid(int $auctionId, int $userId, int $amount): Bid
    {
        Auction::query()->findOrFail($auctionId);

        $bid = DB::transaction(function () use ($auctionId, $userId, $amount): ?Bid {
            // One conditional write decides the bid; it also locks the auction row until commit,
            // so the bidder_no lookup below is serialized per auction.
            $accepted = Auction::query()
                ->whereKey($auctionId)
                ->where('ends_at', '>', now())
                ->where('seller_id', '<>', $userId)
                ->whereRaw('? >= CASE WHEN current_price IS NULL THEN starting_price ELSE current_price + min_increment END', [$amount])
                ->whereNotExists(fn (QueryBuilder $q) => $q->selectRaw('1')->from('bids')
                    ->whereColumn('bids.auction_id', 'auctions.id')
                    ->whereColumn('bids.amount', 'auctions.current_price')
                    ->where('bids.user_id', $userId))
                ->update(['current_price' => $amount, 'updated_at' => now()]);

            if ($accepted === 0) {
                return null;
            }

            $bids = Bid::query()->where('auction_id', $auctionId);
            $bidderNo = (clone $bids)->where('user_id', $userId)->value('bidder_no')
                ?? ((int) (clone $bids)->max('bidder_no')) + 1;

            $bid = Bid::create(['auction_id' => $auctionId, 'user_id' => $userId, 'bidder_no' => $bidderNo, 'amount' => $amount]);
            $auction = Auction::query()->findOrFail($auctionId);

            BidPlaced::dispatch(
                $auctionId,
                $amount,
                $this->minNextBid($auction),
                (int) $bidderNo,
                (clone $bids)->count(),
                $auction->ends_at->toIso8601String(),
                $bid->created_at?->toIso8601String() ?? now()->toIso8601String(),
            );

            return $bid;
        });

        return $bid ?? throw $this->rejection(Auction::query()->findOrFail($auctionId), $userId);
    }

    /**
     * Why the conditional write refused the bid. Read after the fact, so under
     * concurrency the stated minimum can already be stale; the refusal itself is not.
     */
    private function rejection(Auction $auction, int $userId): ValidationException
    {
        $leads = $auction->current_price !== null && Bid::query()
            ->where('auction_id', $auction->id)
            ->where('amount', $auction->current_price)
            ->where('user_id', $userId)
            ->exists();

        $message = match (true) {
            ! $auction->ends_at->isFuture() => __('This auction has ended.'),
            $auction->seller_id === $userId => __("You can't bid on your own car."),
            $leads => __('You are already the highest bidder.'),
            default => __('Bid at least :amount.', ['amount' => '$'.number_format(intdiv($this->minNextBid($auction), 100))]),
        };

        return ValidationException::withMessages(['amount' => $message]);
    }

    public function minNextBid(Auction $auction): int
    {
        return $auction->current_price === null ? $auction->starting_price : $auction->current_price + $auction->min_increment;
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
        ];
    }
}
