<?php

/*
 * End-to-end: a real (headless) Chromium drives the built frontend against the app,
 * like a user would. These guard the flows money depends on.
 */

use App\Interfaces\AuctionServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\Offer;
use App\Models\Payment;
use App\Models\User;

/** Fill the simulated card form shown on checkout and payment pages. */
function payWithCard($page, string $number)
{
    return $page->fill('#card_number', $number)->fill('#expiry', '12/'.now()->addYears(3)->format('y'))->fill('#cvc', '123');
}

test('home and catalogue render without JavaScript errors', function () {
    Auction::factory()->open()->create(['title' => 'Visible car']);

    visit('/')->assertSee('Live car auctions')->assertNoJavaScriptErrors();
    visit('/auctions')->assertSee('Visible car')->assertNoJavaScriptErrors();
});

test('a buyer places a maximum bid and leads', function () {
    $auction = withReserve(['reserve_price' => null]);
    $buyer = User::factory()->create();
    $this->actingAs($buyer);

    visit("/auctions/{$auction->id}")
        ->fill('#amount', '12000')
        ->press('Place bid')
        ->assertSee('You are the highest bidder.')
        ->assertSee('Your maximum:')
        ->assertNoJavaScriptErrors();

    expect($auction->fresh()->current_price)->toBe(1_000_000)
        ->and($auction->fresh()->leader_id)->toBe($buyer->id);
});

test('buy now: a declined card buys nothing, an approved card buys the car', function () {
    $auction = withReserve();
    $this->actingAs(User::factory()->create());

    $page = visit("/auctions/{$auction->id}/checkout");
    payWithCard($page, '4000 0000 0000 0002')->click('form button[type=submit]')
        ->assertSee('Your card was declined. No money was taken.');
    expect($auction->fresh()->closed_at)->toBeNull();

    payWithCard($page, '4242 4242 4242 4242')->click('form button[type=submit]')
        ->assertSee('Paid')
        ->assertSee('Reference')
        ->assertNoJavaScriptErrors();
    expect($auction->fresh()->winner_id)->not->toBeNull()
        ->and(Payment::sole()->status)->toBe('paid');
});

test('the winner pays a won auction from the payment page', function () {
    $winner = User::factory()->create();
    wonBy($winner, 1_000_000);
    $this->actingAs($winner);

    $page = visit('/payments/'.Payment::sole()->id)->assertSee('To pay');
    payWithCard($page, '4242 4242 4242 4242')->click('form button[type=submit]')
        ->assertSee('Reference')
        ->assertNoJavaScriptErrors();

    expect(Payment::sole()->status)->toBe('paid');
});

test('reserve not met: the highest bidder makes an offer the seller accepts', function () {
    $bidder = User::factory()->create();
    $auction = Auction::factory()->ended()->create(['starting_price' => 1_000_000, 'reserve_price' => 1_200_000, 'current_price' => 1_100_000, 'leader_id' => $bidder->id]);
    Bid::factory()->for($auction)->create(['user_id' => $bidder->id, 'amount' => 1_100_000, 'bidder_no' => 1]);
    app(AuctionServiceInterface::class)->close($auction->id);

    $this->actingAs($bidder);
    visit("/auctions/{$auction->id}")
        ->assertSee('Reserve not met: make a deal')
        ->fill('#offer_amount', '11500')
        ->press('Send offer')
        ->assertSee('Waiting for the other side to answer.');

    $this->actingAs($auction->seller);
    visit("/auctions/{$auction->id}")
        ->click('button:has-text("Accept")')
        ->assertNoJavaScriptErrors();

    expect(Offer::sole()->status)->toBe('accepted')
        ->and($auction->fresh()->winner_id)->toBe($bidder->id);
});
