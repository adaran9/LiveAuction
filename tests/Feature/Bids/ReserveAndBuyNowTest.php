<?php

use App\Events\AuctionEnded;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/** Start $10,000, increment $100, reserve $12,000, buy now $15,000. */
function withReserve(array $attributes = []): Auction
{
    return Auction::factory()->open()->create([
        'starting_price' => 1_000_000,
        'min_increment' => 10_000,
        'reserve_price' => 1_200_000,
        'buy_now_price' => 1_500_000,
        ...$attributes,
    ]);
}

function listingInput(array $overrides = []): array
{
    Storage::fake('public');

    return array_merge([
        'description' => 'Fine.', 'make' => 'Audi', 'model' => 'A4', 'first_registration' => '2021-03-15',
        'mileage_km' => '84000', 'fuel' => 'diesel', 'transmission' => 'automatic', 'power_kw' => '120',
        'body_type' => 'estate', 'color' => 'Grey', 'doors' => '5', 'seats' => '5', 'location' => 'Cluj',
        'starting_price' => '10000', 'min_increment' => '100', 'ends_at' => now()->addDays(3)->toIso8601String(),
        'images' => [UploadedFile::fake()->image('a.jpg')],
    ], $overrides);
}

// --- listing ---

test('reserve and buy-now prices are stored in cents', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('auctions.store'), listingInput(['reserve_price' => '12000', 'buy_now_price' => '15000']))
        ->assertSessionHasNoErrors();

    expect(Auction::sole()->only(['reserve_price', 'buy_now_price']))->toBe(['reserve_price' => 1_200_000, 'buy_now_price' => 1_500_000]);
});

test('both prices are optional', function () {
    $this->actingAs(User::factory()->create())->post(route('auctions.store'), listingInput())->assertSessionHasNoErrors();

    expect(Auction::sole()->only(['reserve_price', 'buy_now_price']))->toBe(['reserve_price' => null, 'buy_now_price' => null]);
});

test('reserve and buy-now must make sense against the starting price', function (array $input, string $field) {
    $this->actingAs(User::factory()->create())
        ->post(route('auctions.store'), listingInput($input))
        ->assertSessionHasErrors($field);
})->with([
    'reserve below start' => [['reserve_price' => '9999'], 'reserve_price'],
    'buy now equal to start' => [['buy_now_price' => '10000'], 'buy_now_price'],
    'buy now below reserve' => [['reserve_price' => '13000', 'buy_now_price' => '12000'], 'buy_now_price'],
]);

// --- privacy ---

test('the reserve and the winner id are never sent to buyers', function () {
    $auction = withReserve();
    $auction->forceFill(['winner_id' => User::factory()->create()->id])->save();

    $this->get(route('home'))->assertInertia(fn (Assert $p) => $p->missing('endingSoon.0.reserve_price')->missing('endingSoon.0.winner_id'));
    $this->get(route('auctions.index'))->assertInertia(fn (Assert $p) => $p->missing('auctions.data.0.reserve_price')->missing('auctions.data.0.winner_id'));
    $this->actingAs(User::factory()->create())->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->missing('auction.reserve_price')->missing('auction.winner_id')->where('auction.buy_now_price', 1_500_000));
});

test('the seller sees the reserve on the page and in the edit form', function () {
    $auction = withReserve();

    $this->actingAs($auction->seller)->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->where('auction.reserve_price', 1_200_000));
    $this->actingAs($auction->seller)->get(route('auctions.edit', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->where('auction.reserve_price', 1_200_000));
});

test('reserve badge state: none, not met, met exactly at the reserve', function () {
    $noReserve = withReserve(['reserve_price' => null]);
    $below = withReserve(['current_price' => 1_190_000]);
    $exact = withReserve(['current_price' => 1_200_000]);

    $state = fn (Auction $a) => $this->get(route('auctions.show', $a->id));
    $state($noReserve)->assertInertia(fn (Assert $p) => $p->where('reserveMet', null));
    $state($below)->assertInertia(fn (Assert $p) => $p->where('reserveMet', false));
    $state($exact)->assertInertia(fn (Assert $p) => $p->where('reserveMet', true));
});

// --- bids against buy now ---

test('a bid at or above the buy-now price is rejected', function () {
    $auction = withReserve();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('auctions.bids.store', $auction->id), ['amount' => '15000'])
        ->assertSessionHasErrors(['amount' => 'Use Buy now to get it for $15,000.']);
    $this->actingAs($user)->post(route('auctions.bids.store', $auction->id), ['amount' => '14999'])
        ->assertSessionHasNoErrors();
});

// --- buy now ---

test('buy now ends the auction at that price with the buyer as winner', function () {
    Event::fake([AuctionEnded::class]);
    $auction = withReserve();
    $buyer = User::factory()->create();

    $this->actingAs($buyer)->post(route('auctions.buy-now', $auction->id), buyNowInput($auction))
        ->assertRedirect()->assertSessionHasNoErrors();

    $auction->refresh();
    expect($auction->current_price)->toBe(1_500_000)
        ->and($auction->winner_id)->toBe($buyer->id)
        ->and($auction->closed_at)->not->toBeNull()
        ->and($auction->ends_at->isFuture())->toBeFalse()
        ->and(Bid::sole()->only(['amount', 'user_id']))->toBe(['amount' => 1_500_000, 'user_id' => $buyer->id]);

    Event::assertDispatchedTimes(AuctionEnded::class, 1);
    Event::assertDispatched(AuctionEnded::class, fn (AuctionEnded $e) => $e->broadcastOn()[0]->name === "auctions.{$auction->id}"
        && $e->broadcastWith() === ['final_price' => 1_500_000, 'sold' => true, 'reserve_met' => true]);
});

test('buy now is still available after bids below the buy-now price', function () {
    $auction = withReserve();
    $this->actingAs(User::factory()->create())->post(route('auctions.bids.store', $auction->id), ['amount' => '11000']);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)->post(route('auctions.buy-now', $auction->id), buyNowInput($auction))->assertSessionHasNoErrors();

    expect($auction->fresh()->winner_id)->toBe($buyer->id);
});

test('buy now is refused for guests, the seller, ended, closed or no-buy-now auctions', function () {
    $auction = withReserve();
    $this->post(route('auctions.buy-now', $auction->id), buyNowInput($auction))->assertRedirect(route('login'));

    $this->actingAs($auction->seller)->post(route('auctions.buy-now', $auction->id), buyNowInput($auction))->assertSessionHasErrors('buy_now');

    $user = User::factory()->create();
    $ended = withReserve(['ends_at' => now()->subSecond()]);
    $this->actingAs($user)->post(route('auctions.buy-now', $ended->id), buyNowInput($ended))->assertSessionHasErrors(['buy_now' => 'This auction has ended.']);

    $closed = withReserve();
    $closed->forceFill(['closed_at' => now()])->save();
    $this->actingAs($user)->post(route('auctions.buy-now', $closed->id), buyNowInput($closed))->assertSessionHasErrors('buy_now');

    $none = withReserve(['buy_now_price' => null]);
    $this->actingAs($user)->post(route('auctions.buy-now', $none->id), ['price' => 15000, ...card()])->assertSessionHasErrors(['buy_now' => 'Buy now is not available for this car.']);

    expect(Bid::count())->toBe(0);
});

test('buy now opens a checkout page and changes nothing until the card is paid', function () {
    $auction = withReserve();
    $buyer = User::factory()->create();

    $this->actingAs($buyer)->get(route('auctions.checkout', $auction->id))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('auctions/Checkout')
            ->where('auction.id', $auction->id)->where('auction.buy_now_price', 1_500_000)->where('unavailable', null));

    expect($auction->fresh()->closed_at)->toBeNull()->and(Payment::count())->toBe(0);
});

test('checkout says why buy now is unavailable', function () {
    $auction = withReserve();
    $this->get(route('auctions.checkout', $auction->id))->assertRedirect(route('login'));
    $this->actingAs($auction->seller)->get(route('auctions.checkout', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->where('unavailable', "You can't bid on your own car."));
});

test('a declined card buys nothing: auction keeps running, no bid, no payment, no notifications', function () {
    $auction = withReserve();
    $buyer = User::factory()->create();

    $this->actingAs($buyer)->post(route('auctions.buy-now', $auction->id), buyNowInput($auction, '4000 0000 0000 0002'))
        ->assertSessionHasErrors(['card_number' => 'Your card was declined. No money was taken.']);

    $auction->refresh();
    expect($auction->closed_at)->toBeNull()->and($auction->winner_id)->toBeNull()
        ->and(Bid::count())->toBe(0)->and(Payment::count())->toBe(0)
        ->and($buyer->notifications()->count())->toBe(0);
});

test('a paid buy now records a paid payment and opens the receipt', function () {
    $auction = withReserve();
    $buyer = User::factory()->create();

    $response = $this->actingAs($buyer)->post(route('auctions.buy-now', $auction->id), buyNowInput($auction));

    $payment = Payment::sole();
    $response->assertRedirect(route('payments.show', $payment->id));
    expect($payment->only(['user_id', 'amount', 'status']))->toBe(['user_id' => $buyer->id, 'amount' => 1_500_000, 'status' => 'paid'])
        ->and($payment->reference)->toStartWith('SIM-')
        ->and($payment->paid_at)->not->toBeNull();
});

test('buy now is refused when the price changed since checkout', function () {
    $auction = withReserve();

    $this->actingAs(User::factory()->create())->post(route('auctions.buy-now', $auction->id), ['price' => 14000, ...card()])
        ->assertSessionHasErrors(['buy_now' => 'The buy-now price changed. Check the new price.']);

    expect($auction->fresh()->closed_at)->toBeNull()->and(Payment::count())->toBe(0);
});

test('card fields are validated and never kept in the session', function () {
    $auction = withReserve();

    $this->actingAs(User::factory()->create())->post(route('auctions.buy-now', $auction->id), ['price' => 15000, 'card_number' => '1234', 'expiry' => '01/20', 'cvc' => '1'])
        ->assertSessionHasErrors(['card_number', 'expiry', 'cvc']);
    expect(session()->getOldInput())->not->toHaveKeys(['card_number', 'cvc']);

    $this->actingAs(User::factory()->create())->post(route('auctions.buy-now', $auction->id), buyNowInput($auction, '4000 0000 0000 0002'));
    expect(session()->getOldInput())->not->toHaveKeys(['card_number', 'cvc']);
});

// --- account deletion ---

test('a seller with an ended but not yet closed auction cannot delete the account', function () {
    $auction = Auction::factory()->ended()->create();

    $this->actingAs($auction->seller)->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors('account');
});
