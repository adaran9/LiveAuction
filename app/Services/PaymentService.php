<?php

namespace App\Services;

use App\Interfaces\PaymentServiceInterface;
use App\Models\Auction;
use App\Models\Payment;
use App\Notifications\PaymentReceived;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService implements PaymentServiceInterface
{
    public function openFor(int $auctionId, int $buyerId, int $amount): void
    {
        Payment::query()->firstOrCreate(
            ['auction_id' => $auctionId],
            ['user_id' => $buyerId, 'amount' => $amount, 'status' => 'pending'],
        );
    }

    public function forBuyer(int $paymentId, int $userId): array
    {
        $payment = $this->owned($paymentId, $userId);
        $auction = Auction::query()->with('cover')->findOrFail($payment->auction_id);

        return [
            'id' => $payment->id,
            'amount' => $payment->amount,
            'status' => $payment->status,
            'reference' => $payment->reference,
            'paid_at' => $payment->paid_at?->toIso8601String(),
            'auction' => ['id' => $auction->id, 'title' => $auction->title, 'cover' => $auction->cover?->url],
        ];
    }

    /** The simulated processor declines this test card; any other valid number is approved. */
    private const DECLINED_CARD = '4000000000000002';

    public function authorize(string $cardNumber): string
    {
        if ($cardNumber === self::DECLINED_CARD) {
            throw ValidationException::withMessages(['card_number' => __('Your card was declined. No money was taken.')]);
        }

        return 'SIM-'.Str::upper(Str::random(10));
    }

    public function recordPaid(int $auctionId, int $buyerId, int $amount, string $reference): int
    {
        return Payment::query()->forceCreate([
            'auction_id' => $auctionId,
            'user_id' => $buyerId,
            'amount' => $amount,
            'status' => 'paid',
            'reference' => $reference,
            'paid_at' => now(),
        ])->id;
    }

    public function pay(int $paymentId, int $userId, string $cardNumber): void
    {
        $payment = $this->owned($paymentId, $userId);
        $complete = fn () => ValidationException::withMessages(['payment' => __('This payment is already complete.')]);

        if ($payment->status !== 'pending') {
            throw $complete();
        }

        $reference = $this->authorize($cardNumber);

        // Conditional write: a double click or two tabs can only pay once.
        $paid = Payment::query()->whereKey($payment->id)->where('status', 'pending')->update([
            'status' => 'paid',
            'reference' => $reference,
            'paid_at' => now(),
        ]);

        if ($paid === 0) {
            throw $complete();
        }

        $auction = Auction::query()->findOrFail($payment->auction_id);
        $auction->seller?->notify(new PaymentReceived($auction->id, $auction->title, $payment->amount));
    }

    public function statusFor(array $auctionIds): array
    {
        return Payment::query()->whereIn('auction_id', $auctionIds)->get(['id', 'auction_id', 'status'])
            ->mapWithKeys(fn (Payment $p) => [$p->auction_id => ['id' => $p->id, 'status' => $p->status]])
            ->all();
    }

    public function hasPending(int $userId): bool
    {
        return Payment::query()->where('user_id', $userId)->where('status', 'pending')->exists();
    }

    private function owned(int $paymentId, int $userId): Payment
    {
        $payment = Payment::query()->findOrFail($paymentId);

        if ($payment->user_id !== $userId) {
            throw new AuthorizationException;
        }

        return $payment;
    }
}
