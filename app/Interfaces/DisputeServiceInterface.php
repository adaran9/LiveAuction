<?php

namespace App\Interfaces;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/** Buyer disputes on paid purchases; an admin refunds (simulated) or rejects. */
interface DisputeServiceInterface
{
    /**
     * @throws AuthorizationException when the user is not the buyer
     * @throws ValidationException on `reason` when not allowed (unpaid, too late, already disputed)
     */
    public function open(int $paymentId, int $userId, string $reason, string $description): void;

    /**
     * The dispute on this payment as its buyer sees it, and whether one can still be opened.
     *
     * @return array{status: string|null, reason: string|null, resolution_note: string|null, canOpen: bool}
     */
    public function forPayment(int $paymentId): array;

    /**
     * Open disputes, oldest first, with what the admin needs to decide.
     *
     * @return list<array{id: int, reason: string, description: string, created_at: string|null, amount: int, total: int|null, auction: array{id: int, title: string}, buyer: string|null, seller: string|null}>
     */
    public function openDisputes(): array;

    /**
     * @param  'refund'|'reject'  $decision
     *
     * @throws ValidationException on `decision` when already resolved
     */
    public function resolve(int $disputeId, int $adminId, string $decision, string $note): void;

    public function openCount(): int;
}
