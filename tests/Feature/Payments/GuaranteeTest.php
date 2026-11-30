<?php

use App\Models\Auction;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;

function placeBid(Auction $auction, User $user, string $dollars)
{
    return test()->actingAs($user)->post(route('auctions.bids.store', $auction->id), ['amount' => $dollars]);
}

/** $count won auctions whose 48 h payment deadline has passed. */
function overdue(User $buyer, int $count): void
{
    foreach (range(1, $count) as $i) {
        wonBy($buyer);
    }
    Payment::query()->where('user_id', $buyer->id)->update(['due_at' => now()->subHour()]);
}

test('bidding needs a card on file', function () {
    $user = User::factory()->withoutCard()->create();

    placeBid(withReserve(), $user, '10000')->assertSessionHasErrors(['amount' => 'Add a payment card in Settings before bidding.']);
});

test('a card is saved as brand and last four digits only; a declined card is refused', function () {
    $user = User::factory()->withoutCard()->create();

    $this->actingAs($user)->put(route('payment-method.update'), ['card_number' => '4000 0000 0000 0002', 'expiry' => '12/30', 'cvc' => '123'])
        ->assertSessionHasErrors(['card_number' => 'Your card was declined. No money was taken.']);
    $this->actingAs($user)->put(route('payment-method.update'), ['card_number' => '4242 4242 4242 4242', 'expiry' => '12/30', 'cvc' => '123'])
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->only(['card_brand', 'card_last4']))->toBe(['card_brand' => 'Visa', 'card_last4' => '4242'])
        ->and($user->card_token)->toStartWith('SIM-')
        ->and(json_encode($user->getAttributes()))->not->toContain('4242424242424242');
});

test('the first bid ever holds the commission on that bid as the account guarantee, once', function () {
    $user = User::factory()->create();

    placeBid(withReserve(), $user, '10000')->assertSessionHasNoErrors();
    placeBid(withReserve(), $user, '14000')->assertSessionHasNoErrors();

    expect($user->fresh()->only(['guarantee_status', 'guarantee_amount']))->toBe(['guarantee_status' => 'held', 'guarantee_amount' => 50_000])
        ->and($user->fresh()->guarantee_reference)->toStartWith('SIM-');
});

test('a won auction must be paid within 48 hours', function () {
    $winner = User::factory()->create();
    wonBy($winner);

    expect(Payment::sole()->due_at->diffInHours(now()->addHours(48)))->toBeLessThan(1);
});

test('three overdue payments forfeit the guarantee and block bidding and buy now', function () {
    $user = User::factory()->create();
    placeBid(withReserve(), $user, '10000');
    overdue($user, 3);
    $auction = withReserve();

    placeBid($auction, $user, '10000')->assertSessionHasErrors(['amount' => 'You have 3 unpaid cars past their deadline. Your guarantee was kept and bidding is blocked until you pay them.']);
    $this->actingAs($user)->post(route('auctions.buy-now', $auction->id), buyNowInput($auction))
        ->assertSessionHasErrors(['buy_now' => 'You have 3 unpaid cars past their deadline. Your guarantee was kept and bidding is blocked until you pay them.']);

    expect($user->fresh()->guarantee_status)->toBe('forfeited');
});

test('two overdue payments still allow bidding', function () {
    $user = User::factory()->create();
    overdue($user, 2);

    placeBid(withReserve(), $user, '10000')->assertSessionHasNoErrors();
});

test('after paying the debts down, the next bid places a new guarantee', function () {
    $user = User::factory()->create();
    placeBid(withReserve(), $user, '10000');
    overdue($user, 3);
    placeBid(withReserve(), $user, '10000');

    $this->actingAs($user)->post(route('payments.pay', Payment::query()->where('user_id', $user->id)->value('id')), card());
    placeBid(withReserve(), $user, '12000')->assertSessionHasNoErrors();

    expect($user->fresh()->only(['guarantee_status', 'guarantee_amount']))->toBe(['guarantee_status' => 'held', 'guarantee_amount' => 60_000]);
});

test('the scheduler forfeits guarantees of accounts with three overdue payments', function () {
    $user = User::factory()->create();
    placeBid(withReserve(), $user, '10000');
    overdue($user, 3);

    Artisan::call('auctions:close');

    expect($user->fresh()->guarantee_status)->toBe('forfeited');
});

test('the card cannot be removed while the guarantee is held', function () {
    $user = User::factory()->create();
    placeBid(withReserve(), $user, '10000');

    $this->actingAs($user)->delete(route('payment-method.destroy'))
        ->assertSessionHasErrors(['card' => 'Your card secures the bidding guarantee. Replace it instead of removing it.']);

    $fresh = User::factory()->create();
    $this->actingAs($fresh)->delete(route('payment-method.destroy'))->assertSessionHasNoErrors();
    expect($fresh->fresh()->card_last4)->toBeNull();
});

test('the settings page and the car page show the card and the bidding state', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('payment-method.edit'))
        ->assertInertia(fn (Assert $p) => $p->component('settings/PaymentMethod')
            ->where('billing.card', ['brand' => 'Visa', 'last4' => '4242'])->where('billing.guarantee', null)->where('billing.blocked', false));

    $this->actingAs(User::factory()->withoutCard()->create())->get(route('auctions.show', withReserve()->id))
        ->assertInertia(fn (Assert $p) => $p->where('billing.card', null));
});
