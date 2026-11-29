<?php

namespace App\Interfaces;

use App\Models\Auction;
use App\Models\Bid;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

/**
 * Placing bids. All money is integer cents.
 */
interface BidServiceInterface
{
    /**
     * @throws ModelNotFoundException when the auction does not exist
     * @throws ValidationException on `amount` when the bid is rejected
     */
    public function placeBid(int $auctionId, int $userId, int $amount): Bid;

    /**
     * Buy the car at its buy-now price: closes the auction with this user as winner.
     *
     * @throws ModelNotFoundException when the auction does not exist
     * @throws ValidationException on `buy_now` when not possible
     */
    public function buyNow(int $auctionId, int $userId): Bid;

    /**
     * null when the auction has no reserve; otherwise whether the current bid reaches it.
     */
    public function reserveMet(Auction $auction): ?bool;

    /**
     * The lowest amount the next bid may be.
     */
    public function minNextBid(Auction $auction): int;

    /**
     * Bid data for the auction page: last 20 bids (anonymous), count, next minimum and the viewer's own label.
     *
     * @return array{bids: list<array{amount: int, bidder_no: int, created_at: string|null}>, bidCount: int, minNextBid: int, myBidderNo: int|null, reserveMet: bool|null}
     */
    public function pageState(Auction $auction, ?int $userId): array;
}
