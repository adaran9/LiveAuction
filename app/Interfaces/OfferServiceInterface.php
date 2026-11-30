<?php

namespace App\Interfaces;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Negotiation after an auction ended with bids below its reserve: the seller and the highest
 * bidder exchange offers for 24 hours. An accepted offer sells the car (payment due in 48 h).
 */
interface OfferServiceInterface
{
    /**
     * The negotiation as this user may see it; null when they are not one of the two parties.
     *
     * @return array{role: string, endsAt: string, open: bool, offers: list<array{id: int, from_role: string, amount: int, status: string, created_at: string|null}>, canOffer: bool, canRespond: bool, min: int, max: int|null}|null
     */
    public function forViewer(int $auctionId, ?int $userId): ?array;

    /**
     * Make an offer (cents), or counter the other side's pending one.
     *
     * @throws AuthorizationException when the user is not a party or there is nothing to negotiate
     * @throws ValidationException on `amount`
     */
    public function make(int $auctionId, int $userId, int $amount): void;

    /**
     * @throws AuthorizationException when not the other party's pending offer
     * @throws ValidationException on `offer`
     */
    public function accept(int $offerId, int $userId): void;

    /**
     * @throws AuthorizationException when not the other party's pending offer
     * @throws ValidationException on `offer`
     */
    public function decline(int $offerId, int $userId): void;
}
