<?php

use App\Models\Dispute;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\DisputeOpened;
use App\Notifications\DisputeResolved;
use Inertia\Testing\AssertableInertia as Assert;

/** A car won and paid by a new buyer. Returns [buyer, payment]. */
function paidPurchase(): array
{
    $buyer = User::factory()->create();
    wonBy($buyer, 1_000_000);
    test()->actingAs($buyer)->post(route('payments.pay', Payment::sole()->id), card());

    return [$buyer, Payment::sole()->fresh()];
}

function dispute(User $user, Payment $payment, array $data = ['reason' => 'not_as_described', 'description' => 'The gearbox slips, not mentioned in the listing.'])
{
    return test()->actingAs($user)->post(route('payments.disputes.store', $payment->id), $data);
}

test('the buyer opens a dispute after paying; the seller is told', function () {
    [$buyer, $payment] = paidPurchase();

    dispute($buyer, $payment)->assertSessionHasNoErrors();

    expect(Dispute::sole()->only(['reason', 'status', 'buyer_id']))->toBe(['reason' => 'not_as_described', 'status' => 'open', 'buyer_id' => $buyer->id])
        ->and($payment->auction->seller->fresh()->notifications->pluck('type'))->toContain(DisputeOpened::class);
    $this->actingAs($buyer)->get(route('payments.show', $payment->id))->assertInertia(fn (Assert $p) => $p->where('dispute.status', 'open'));
});

test('one dispute per payment, only by the buyer, only paid, only within 7 days', function () {
    [$buyer, $payment] = paidPurchase();

    dispute(User::factory()->create(), $payment)->assertForbidden();
    dispute($buyer, $payment, ['reason' => 'nope', 'description' => 'x'])->assertSessionHasErrors(['reason', 'description']);

    $this->travel(8)->days();
    dispute($buyer, $payment)->assertSessionHasErrors(['reason' => 'Disputes can be opened within 7 days of paying.']);
    $this->travelBack();

    dispute($buyer, $payment);
    dispute($buyer, $payment)->assertSessionHasErrors(['reason' => 'This purchase already has a dispute.']);

    $unpaidBuyer = User::factory()->create();
    wonBy($unpaidBuyer);
    dispute($unpaidBuyer, Payment::query()->where('user_id', $unpaidBuyer->id)->sole())
        ->assertSessionHasErrors(['reason' => 'Only paid purchases can be disputed.']);
});

test('the admin refunds: the payment is refunded, leaves the stats, both sides are told', function () {
    [$buyer, $payment] = paidPurchase();
    dispute($buyer, $payment);

    $this->actingAs(admin())->get(route('admin.disputes'))
        ->assertInertia(fn (Assert $p) => $p->component('admin/Disputes')->where('disputes.0.total', $payment->total)->where('disputes.0.reason', 'not_as_described'));
    $this->actingAs(admin())->post(route('admin.disputes.resolve', Dispute::sole()->id), ['decision' => 'refund', 'note' => 'Seller confirmed the fault.'])
        ->assertSessionHasNoErrors();

    expect($payment->fresh()->status)->toBe('refunded')
        ->and(Dispute::sole()->only(['status', 'resolution_note']))->toBe(['status' => 'refunded', 'resolution_note' => 'Seller confirmed the fault.'])
        ->and($buyer->fresh()->notifications->pluck('type'))->toContain(DisputeResolved::class);
    $this->actingAs(admin())->get(route('admin.dashboard'))->assertInertia(fn (Assert $p) => $p->where('stats.sold', 0)->where('stats.earned', 0)->where('stats.openDisputes', 0));
});

test('the admin rejects: the payment stays paid; a decision is final', function () {
    [$buyer, $payment] = paidPurchase();
    dispute($buyer, $payment);
    $id = Dispute::sole()->id;

    $this->actingAs(admin())->post(route('admin.disputes.resolve', $id), ['decision' => 'reject', 'note' => 'Described in the condition report.']);
    $this->actingAs(admin())->post(route('admin.disputes.resolve', $id), ['decision' => 'refund', 'note' => 'changed mind'])
        ->assertSessionHasErrors(['decision' => 'This dispute is already resolved.']);

    expect($payment->fresh()->status)->toBe('paid')->and(Dispute::sole()->status)->toBe('rejected');
});
