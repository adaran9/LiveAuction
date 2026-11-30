<?php

namespace App\Services;

use App\Interfaces\BillingServiceInterface;
use App\Interfaces\FeeServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class BillingService implements BillingServiceInterface
{
    /** Overdue payments that forfeit the guarantee and block bidding. */
    public const OVERDUE_LIMIT = 3;

    public function __construct(
        private readonly PaymentServiceInterface $payments,
        private readonly FeeServiceInterface $fees,
    ) {}

    public function status(?int $userId): ?array
    {
        $user = $userId === null ? null : User::query()->find($userId);

        if ($user === null) {
            return null;
        }

        $overdue = $this->overdueCount($user->id);

        return [
            'card' => $user->card_last4 === null ? null : ['brand' => (string) $user->card_brand, 'last4' => $user->card_last4],
            'guarantee' => $user->guarantee_status === 'none' ? null : ['amount' => (int) $user->guarantee_amount, 'status' => $user->guarantee_status],
            'overdue' => $overdue,
            'blocked' => $overdue >= self::OVERDUE_LIMIT,
        ];
    }

    public function saveCard(int $userId, string $cardNumber): void
    {
        // The simulated gateway approves the card and returns a token; the number is dropped here.
        $token = $this->payments->authorize($cardNumber);

        User::query()->whereKey($userId)->update([
            'card_brand' => match ($cardNumber[0] ?? '') {
                '4' => 'Visa',
                '5', '2' => 'Mastercard',
                '3' => 'American Express',
                default => 'Card',
            },
            'card_last4' => substr($cardNumber, -4),
            'card_token' => $token,
        ]);
    }

    public function removeCard(int $userId): void
    {
        $removed = User::query()->whereKey($userId)->where('guarantee_status', '<>', 'held')
            ->update(['card_brand' => null, 'card_last4' => null, 'card_token' => null]);

        if ($removed === 0) {
            throw ValidationException::withMessages(['card' => __('Your card secures the bidding guarantee. Replace it instead of removing it.')]);
        }
    }

    public function ensureCanBid(int $userId, int $amount, string $field): void
    {
        $user = User::query()->findOrFail($userId);

        if ($user->card_token === null) {
            throw ValidationException::withMessages([$field => __('Add a payment card in Settings before bidding.')]);
        }

        $this->ensureCanBuy($userId, $field);

        // First bid (or first after a forfeit): hold the commission on this bid. Guarded, so two
        // simultaneous first bids hold it once.
        User::query()->whereKey($userId)->where('guarantee_status', '<>', 'held')->update([
            'guarantee_status' => 'held',
            'guarantee_amount' => $this->fees->commission($amount),
            'guarantee_reference' => $this->payments->hold((string) $user->card_token, $this->fees->commission($amount)),
        ]);
    }

    public function ensureCanBuy(int $userId, string $field): void
    {
        if ($this->overdueCount($userId) < self::OVERDUE_LIMIT) {
            return;
        }

        $this->forfeit($userId);

        throw ValidationException::withMessages([$field => __('You have :count unpaid cars past their deadline. Your guarantee was kept and bidding is blocked until you pay them.', ['count' => self::OVERDUE_LIMIT])]);
    }

    public function forfeitOverdue(): int
    {
        $userIds = Payment::query()->where('status', 'pending')->where('due_at', '<', now())->whereNotNull('user_id')
            ->groupBy('user_id')->havingRaw('count(*) >= ?', [self::OVERDUE_LIMIT])->pluck('user_id');

        return $userIds->sum(fn ($id) => $this->forfeit((int) $id));
    }

    private function forfeit(int $userId): int
    {
        return User::query()->whereKey($userId)->where('guarantee_status', 'held')->update(['guarantee_status' => 'forfeited']);
    }

    private function overdueCount(int $userId): int
    {
        return Payment::query()->where('user_id', $userId)->where('status', 'pending')->where('due_at', '<', now())->count();
    }
}
