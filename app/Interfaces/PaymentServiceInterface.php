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
     * @throws ValidationException on `payment` when already paid, on `card_number` when declined
     */
    public function pay(int $paymentId, int $userId, string $cardNumber, string $destination): void;

    /**
     * Simulated card authorization: returns a SIM- reference, or refuses the test card
     * 4000 0000 0000 0002. The number is not stored.
     *
     * @throws ValidationException on `card_number` when declined
     */
    public function authorize(string $cardNumber): string;

    /**
     * Simulated hold of $amount (cents) on a stored card token. Returns its SIM- reference.
     */
    public function hold(string $cardToken, int $amount): string;

    /**
     * Record an already authorized buy-now purchase as paid, with the buyer's costs for $destination. Returns the payment id.
     */
    public function recordPaid(int $auctionId, int $buyerId, int $amount, string $reference, string $destination): int;

    /**
     * @param  list<int>  $auctionIds
     * @return array<int, array{id: int, status: string}> keyed by auction id
     */
    public function statusFor(array $auctionIds): array;

    public function hasPending(int $userId): bool;
}
