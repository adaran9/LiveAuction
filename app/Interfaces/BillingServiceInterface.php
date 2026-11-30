<?php

namespace App\Interfaces;

use Illuminate\Validation\ValidationException;

/**
 * Card on file and the account guarantee (simulated). One guarantee per account: held on the
 * first bid, equal to the commission on that bid; forfeited at 3 overdue payments, which also
 * blocks bidding and buy now until the debts are paid.
 */
interface BillingServiceInterface
{
    /**
     * What a page may show about the viewer's billing; null for guests.
     *
     * @return array{card: array{brand: string, last4: string}|null, guarantee: array{amount: int, status: string}|null, overdue: int, blocked: bool}|null
     */
    public function status(?int $userId): ?array;

    /**
     * @throws ValidationException on `card_number` when declined
     */
    public function saveCard(int $userId, string $cardNumber): void;

    /**
     * @throws ValidationException on `card` while the guarantee is held
     */
    public function removeCard(int $userId): void;

    /**
     * Before a bid of $amount (cents): card on file, not blocked; places the guarantee if none is held.
     *
     * @throws ValidationException on $field
     */
    public function ensureCanBid(int $userId, int $amount, string $field): void;

    /**
     * Before buy now: not blocked by overdue payments.
     *
     * @throws ValidationException on $field
     */
    public function ensureCanBuy(int $userId, string $field): void;

    /**
     * Scheduler sweep: forfeit the guarantee of every account with too many overdue payments.
     *
     * @return int accounts forfeited
     */
    public function forfeitOverdue(): int;
}
