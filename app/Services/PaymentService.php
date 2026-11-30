<?php

namespace App\Services;

use App\Interfaces\FeeServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use App\Models\Auction;
use App\Models\Payment;
use App\Notifications\PaymentReceived;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService implements PaymentServiceInterface
{
    /** A won car must be paid within this many hours; after that the payment is overdue. */
    public const DUE_HOURS = 48;

    public function __construct(private readonly FeeServiceInterface $fees) {}

    public function openFor(int $auctionId, int $buyerId, int $amount): void
    {
        Payment::query()->firstOrCreate(
            ['auction_id' => $auctionId],
            ['user_id' => $buyerId, 'amount' => $amount, 'status' => 'pending', 'due_at' => now()->addHours(self::DUE_HOURS)],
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
            'due_at' => $payment->due_at?->toIso8601String(),
            // Where the car is (for the live estimate) and, once paid, what was charged.
            'country' => $auction->country,
            'breakdown' => $payment->total === null ? null : $payment->only(['commission', 'auction_fee', 'vat', 'transport', 'destination_country', 'total']),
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

    public function hold(string $cardToken, int $amount): string
    {
        // Simulated: a stored card was approved when it was saved, so the hold always succeeds.
        return 'SIM-'.Str::upper(Str::random(10));
    }

    public function recordPaid(int $auctionId, int $buyerId, int $amount, string $reference, string $destination): int
    {
        return Payment::query()->forceCreate([
            'auction_id' => $auctionId,
            'user_id' => $buyerId,
            'amount' => $amount,
            ...$this->costs($auctionId, $amount, $destination),
            'status' => 'paid',
            'reference' => $reference,
            'paid_at' => now(),
        ])->id;
    }

    public function pay(int $paymentId, int $userId, string $cardNumber, string $destination): void
    {
        $payment = $this->owned($paymentId, $userId);
        $complete = fn () => ValidationException::withMessages(['payment' => __('This payment is already complete.')]);

        if ($payment->status !== 'pending') {
            throw $complete();
        }

        $reference = $this->authorize($cardNumber);

        // Conditional write: a double click or two tabs can only pay once.
        $paid = Payment::query()->whereKey($payment->id)->where('status', 'pending')->update([
            ...$this->costs($payment->auction_id, $payment->amount, $destination),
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

    /**
     * The buyer's costs fixed at payment time, from the car's country to the chosen destination.
     *
     * @return array{commission: int, auction_fee: int, vat: int, transport: int, destination_country: string, total: int}
     */
    private function costs(int $auctionId, int $amount, string $destination): array
    {
        $from = Auction::query()->whereKey($auctionId)->value('country');
        $b = $this->fees->breakdown($amount, is_string($from) ? $from : null, $destination);

        return [
            'commission' => $b['commission'],
            'auction_fee' => $b['auction_fee'],
            'vat' => $b['vat'],
            'transport' => $b['transport'],
            'destination_country' => $destination,
            'total' => $b['total'],
        ];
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
