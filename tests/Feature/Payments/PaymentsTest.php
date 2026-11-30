<?php

use App\Interfaces\AuctionServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentReceived;
use Inertia\Testing\AssertableInertia as Assert;

/** An ended auction won by $winner at $amount, closed through the service. */
function wonBy(User $winner, int $amount = 1_200_000, array $attributes = []): Auction
{
    $auction = Auction::factory()->ended()->create(['starting_price' => 1_000_000, ...$attributes]);
    Bid::factory()->for($auction)->create(['user_id' => $winner->id, 'amount' => $amount, 'bidder_no' => 1]);
    $auction->forceFill(['current_price' => $amount])->save();
    app(AuctionServiceInterface::class)->close($auction->id);

    return $auction->fresh();
}

test('winning creates one pending payment for the final price; unsold creates none', function () {
    $winner = User::factory()->create();
    $auction = wonBy($winner);
    app(AuctionServiceInterface::class)->close($auction->id);

    $unsold = wonBy(User::factory()->create(), 1_000_000, ['reserve_price' => 1_500_000]);

    expect(Payment::where('auction_id', $auction->id)->sole()->only(['user_id', 'amount', 'status']))
        ->toBe(['user_id' => $winner->id, 'amount' => 1_200_000, 'status' => 'pending'])
        ->and(Payment::where('auction_id', $unsold->id)->exists())->toBeFalse();
});

test('buy now creates a paid payment at the buy-now price', function () {
    $auction = Auction::factory()->open()->create(['buy_now_price' => 2_000_000]);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)->post(route('auctions.buy-now', $auction->id), buyNowInput($auction));

    expect(Payment::sole()->only(['user_id', 'amount', 'status']))->toBe(['user_id' => $buyer->id, 'amount' => 2_000_000, 'status' => 'paid']);
});

test('a declined card leaves the payment of a won auction pending', function () {
    $winner = User::factory()->create();
    wonBy($winner);
    $payment = Payment::sole();

    $this->actingAs($winner)->post(route('payments.pay', $payment->id), card('4000 0000 0000 0002'))
        ->assertSessionHasErrors(['card_number' => 'Your card was declined. No money was taken.']);
    $this->actingAs($winner)->post(route('payments.pay', $payment->id), [])->assertSessionHasErrors(['card_number', 'expiry', 'cvc']);

    expect($payment->fresh()->only(['status', 'reference']))->toBe(['status' => 'pending', 'reference' => null]);
});

test('the buyer pays (simulated): paid, SIM reference, seller notified', function () {
    $winner = User::factory()->create();
    $auction = wonBy($winner);
    $payment = Payment::sole();

    $this->actingAs($winner)->get(route('payments.show', $payment->id))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('payments/Show')->where('payment.status', 'pending')->where('payment.amount', 1_200_000)->where('payment.auction.id', $auction->id));

    $this->actingAs($winner)->post(route('payments.pay', $payment->id), card())->assertRedirect()->assertSessionHasNoErrors();

    $payment->refresh();
    expect($payment->status)->toBe('paid')
        ->and($payment->reference)->toStartWith('SIM-')
        ->and($payment->paid_at)->not->toBeNull()
        ->and($auction->seller->fresh()->notifications->pluck('type')->all())->toContain(PaymentReceived::class);

    $this->actingAs($winner)->post(route('payments.pay', $payment->id), card())->assertSessionHasErrors(['payment' => 'This payment is already complete.']);
});

test('only the buyer can see or pay a payment', function () {
    wonBy(User::factory()->create());
    $payment = Payment::sole();
    $other = User::factory()->create();

    $this->get(route('payments.show', $payment->id))->assertRedirect(route('login'));
    $this->actingAs($other)->get(route('payments.show', $payment->id))->assertForbidden();
    $this->actingAs($other)->post(route('payments.pay', $payment->id), card())->assertForbidden();
    expect($payment->fresh()->status)->toBe('pending');
});

test('account pages and the auction page show the payment state', function () {
    $winner = User::factory()->create();
    $auction = wonBy($winner);
    $payment = Payment::sole();

    $this->actingAs($winner)->get(route('account.bids'))
        ->assertInertia(fn (Assert $p) => $p->where('won.0.payment', ['id' => $payment->id, 'status' => 'pending']));
    $this->actingAs($winner)->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->where('payment', ['id' => $payment->id, 'status' => 'pending']));
    $this->actingAs($auction->seller)->get(route('account.auctions'))
        ->assertInertia(fn (Assert $p) => $p->where('listings.0.payment_status', 'pending'));
    $this->actingAs(User::factory()->create())->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->where('payment', null));
});

test('a buyer with a pending payment cannot delete the account; after paying they can', function () {
    $winner = User::factory()->create();
    wonBy($winner);

    $this->actingAs($winner)->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors(['account' => 'You have a payment to complete.']);

    $this->actingAs($winner)->post(route('payments.pay', Payment::sole()->id), card());
    $this->actingAs($winner)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

    expect(User::find($winner->id))->toBeNull();
});
