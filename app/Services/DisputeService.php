<?php

namespace App\Services;

use App\Interfaces\DisputeServiceInterface;
use App\Models\Auction;
use App\Models\Dispute;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\DisputeOpened;
use App\Notifications\DisputeResolved;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DisputeService implements DisputeServiceInterface
{
    public function open(int $paymentId, int $userId, string $reason, string $description): void
    {
        $payment = Payment::query()->findOrFail($paymentId);
        $fail = fn (string $m) => ValidationException::withMessages(['reason' => __($m)]);

        if ($payment->user_id !== $userId) {
            throw new AuthorizationException;
        }
        if ($payment->status !== 'paid' || $payment->paid_at === null) {
            throw $fail('Only paid purchases can be disputed.');
        }
        if ($payment->paid_at->addDays(Dispute::WINDOW_DAYS)->isPast()) {
            throw $fail('Disputes can be opened within 7 days of paying.');
        }
        if (Dispute::query()->where('payment_id', $paymentId)->exists()) {
            throw $fail('This purchase already has a dispute.');
        }

        Dispute::query()->create([
            'payment_id' => $paymentId,
            'auction_id' => $payment->auction_id,
            'buyer_id' => $userId,
            'reason' => $reason,
            'description' => $description,
        ]);

        $auction = Auction::query()->findOrFail($payment->auction_id);
        $auction->seller?->notify(new DisputeOpened($auction->id, $auction->title));
    }

    public function forPayment(int $paymentId): array
    {
        $payment = Payment::query()->findOrFail($paymentId);
        $dispute = Dispute::query()->where('payment_id', $paymentId)->first();
        $inWindow = $payment->status === 'paid' && $payment->paid_at !== null
            && $payment->paid_at->addDays(Dispute::WINDOW_DAYS)->isFuture();

        return [
            'status' => $dispute?->status,
            'reason' => $dispute?->reason,
            'resolution_note' => $dispute?->resolution_note,
            'canOpen' => $dispute === null && $inWindow,
        ];
    }

    public function openDisputes(): array
    {
        return array_values(Dispute::query()->with(['payment', 'auction.seller:id,name', 'buyer:id,name'])
            ->where('status', 'open')->orderBy('id')->get()
            ->map(fn (Dispute $d) => [
                'id' => $d->id,
                'reason' => $d->reason,
                'description' => $d->description,
                'created_at' => $d->created_at?->toIso8601String(),
                'amount' => (int) $d->payment?->amount,
                'total' => $d->payment?->total,
                'auction' => ['id' => $d->auction_id, 'title' => (string) $d->auction?->title],
                'buyer' => $d->buyer?->name,
                'seller' => $d->auction?->seller?->name,
            ])->all());
    }

    public function resolve(int $disputeId, int $adminId, string $decision, string $note): void
    {
        $dispute = Dispute::query()->findOrFail($disputeId);
        $refund = $decision === 'refund';

        DB::transaction(function () use ($dispute, $adminId, $refund, $note): void {
            // Guarded: a dispute is decided once.
            $done = Dispute::query()->whereKey($dispute->id)->where('status', 'open')->update([
                'status' => $refund ? 'refunded' : 'rejected',
                'resolution_note' => $note,
                'resolved_by' => $adminId,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);

            if ($done === 0) {
                throw ValidationException::withMessages(['decision' => __('This dispute is already resolved.')]);
            }

            if ($refund) {
                // Simulated refund: the money goes back to the buyer; the sale no longer counts.
                Payment::query()->whereKey($dispute->payment_id)->where('status', 'paid')
                    ->update(['status' => 'refunded', 'refunded_at' => now(), 'updated_at' => now()]);
            }
        });

        $auction = Auction::query()->findOrFail($dispute->auction_id);
        foreach ([User::query()->find($dispute->buyer_id), $auction->seller] as $party) {
            $party?->notify(new DisputeResolved($auction->id, $auction->title, $refund));
        }
    }

    public function openCount(): int
    {
        return Dispute::query()->where('status', 'open')->count();
    }
}
