<?php

namespace App\Interfaces;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Simulated payments for won auctions. Money in cents. No real provider yet.
 */
interface PaymentServiceInterface
{
    /**
     * Open the pending payment for a won auction (idempotent: one per auction).
     */
    public function openFor(int $auctionId, int $buyerId, int $amount): void;

    /**
     * @return array{id: int, amount: int, status: string, reference: string|null, paid_at: string|null, auction: array{id: int, title: string, cover: string|null}}
     *
     * @throws AuthorizationException when the user is not the buyer
     */
    public function forBuyer(int $paymentId, int $userId): array;

    /**
     * Mark the payment paid with a simulated reference and tell the seller.
     *
     * @throws AuthorizationException when the user is not the buyer
     * @throws ValidationException on `payment` when already paid
     */
    public function pay(int $paymentId, int $userId): void;

    /**
     * @param  list<int>  $auctionIds
     * @return array<int, array{id: int, status: string}> keyed by auction id
     */
    public function statusFor(array $auctionIds): array;

    public function hasPending(int $userId): bool;
}
