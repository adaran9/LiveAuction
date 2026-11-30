<?php

use App\Models\Auction;
use App\Models\Payment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a listing needs a known country', function () {
    $this->actingAs(User::factory()->create())->post(route('auctions.store'), listingInput(['country' => 'XX']))
        ->assertSessionHasErrors('country');
    $this->actingAs(User::factory()->create())->post(route('auctions.store'), listingInput(['country' => 'DE']))
        ->assertSessionHasNoErrors();

    expect(Auction::sole()->country)->toBe('DE');
});

test('the car page, checkout and payment page get the rates for the live estimate', function () {
    $auction = withReserve(['country' => 'DE']);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->where('auction.country', 'DE')
            ->where('pricing.fees.commission_bp', 500)->where('pricing.countries.RO', 'Romania'));
    $this->actingAs($buyer)->get(route('auctions.checkout', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->where('auction.country', 'DE')->where('pricing.fees.vat_bp', 2100));
});

test('paying a won auction stores the breakdown for the chosen destination and charges the total', function () {
    $winner = User::factory()->create();
    wonBy($winner, 1_000_000, ['country' => 'RO']);
    $payment = Payment::sole();

    $this->actingAs($winner)->get(route('payments.show', $payment->id))
        ->assertInertia(fn (Assert $p) => $p->where('payment.country', 'RO')->has('pricing.fees'));

    $this->actingAs($winner)->post(route('payments.pay', $payment->id), [...card(), 'destination_country' => 'US'])
        ->assertSessionHasNoErrors();

    expect($payment->fresh()->only(['amount', 'commission', 'auction_fee', 'vat', 'transport', 'destination_country', 'total', 'status']))->toBe([
        'amount' => 1_000_000, 'commission' => 50_000, 'auction_fee' => 9_900, 'vat' => 0, 'transport' => 180_000,
        'destination_country' => 'US', 'total' => 1_239_900, 'status' => 'paid',
    ]);
});

test('buy now stores the breakdown for the chosen destination', function () {
    $auction = withReserve(['country' => 'RO']);

    $this->actingAs(User::factory()->create())
        ->post(route('auctions.buy-now', $auction->id), [...buyNowInput($auction), 'destination_country' => 'HU'])
        ->assertSessionHasNoErrors();

    // $15,000: commission $750, fee $99, VAT 21% of $849 = $178.29, neighbour transport $600.
    expect(Payment::sole()->only(['amount', 'commission', 'vat', 'transport', 'destination_country', 'total']))->toBe([
        'amount' => 1_500_000, 'commission' => 75_000, 'vat' => 17_829, 'transport' => 60_000,
        'destination_country' => 'HU', 'total' => 1_662_729,
    ]);
});

test('the destination must be a known country', function () {
    $winner = User::factory()->create();
    wonBy($winner);

    $this->actingAs($winner)->post(route('payments.pay', Payment::sole()->id), [...card(), 'destination_country' => 'ZZ'])
        ->assertSessionHasErrors('destination_country');
    expect(Payment::sole()->status)->toBe('pending');
});
