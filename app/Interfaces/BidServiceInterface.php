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
     * Set or raise this user's maximum (proxy bid, cents). The system bids for them one increment
     * at a time up to it. Returns the new price and whether this user now leads.
     *
     * @return array{price: int, leading: bool}
     *
     * @throws ModelNotFoundException when the auction does not exist
     * @throws ValidationException on `amount` when refused
     */
    public function placeBid(int $auctionId, int $userId, int $amount): array;

    /**
     * Pay by card and buy the car at its buy-now price. The card is authorized first; only a
     * paid purchase closes the auction with this user as winner. Returns the payment id.
     *
     * @param  int  $expectedPrice  buy-now price (cents) the buyer saw at checkout
     * @param  string  $destination  ISO-2 delivery country (VAT and transport)
     *
     * @throws ModelNotFoundException when the auction does not exist
     * @throws ValidationException on `card_number` when declined, on `buy_now` when not possible
     */
    public function buyNow(int $auctionId, int $userId, int $expectedPrice, string $cardNumber, string $destination): int;

    /**
     * Checkout page data: the car and its buy-now price, plus why buying is not possible (or null).
     *
     * @return array{auction: array{id: int, title: string, cover: string|null, buy_now_price: int|null, country: string|null}, unavailable: string|null}
     *
     * @throws ModelNotFoundException when the auction does not exist
     */
    public function checkout(int $auctionId, int $userId): array;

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
     * @return array{bids: list<array{amount: int, bidder_no: int, created_at: string|null}>, bidCount: int, minNextBid: int, myBidderNo: int|null, myMax: int|null, reserveMet: bool|null}
     */
    public function pageState(Auction $auction, ?int $userId): array;
}
