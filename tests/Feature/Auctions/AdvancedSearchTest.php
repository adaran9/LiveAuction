<?php

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('more filters narrow the results', function (array $query, array $match, array $miss) {
    Auction::factory()->open()->create([...$match, 'title' => 'Match']);
    Auction::factory()->open()->create([...$miss, 'title' => 'Miss']);

    expect(catalogue($query))->toBe(['Match']);
})->with([
    'text search' => [['q' => 'carrera'], ['title' => 'x', 'variant' => 'Carrera S'], ['variant' => 'Base']],
    'several fuels' => [['fuel' => ['electric', 'hybrid']], ['fuel' => 'hybrid'], ['fuel' => 'diesel']],
    'several bodies' => [['body_type' => ['suv']], ['body_type' => 'suv'], ['body_type' => 'estate']],
    'country' => [['country' => ['DE']], ['country' => 'DE'], ['country' => 'RO']],
    'price from' => [['price_min' => '15000'], ['starting_price' => 1_600_000], ['starting_price' => 1_000_000]],
    'power from (hp)' => [['power_min' => '200'], ['power_kw' => 150], ['power_kw' => 100]],
    'power up to (hp)' => [['power_max' => '150'], ['power_kw' => 100], ['power_kw' => 150]],
    'seats from' => [['seats_min' => '7'], ['seats' => 7], ['seats' => 5]],
    'no damage' => [['damage' => 'none'], ['damaged' => false], ['damaged' => true]],
    'with damage' => [['damage' => 'any'], ['damaged' => true], ['damaged' => false]],
    'all ticked equipment' => [['equipment' => ['navigation', 'heated_seats']], ['equipment' => ['navigation', 'heated_seats', 'bluetooth']], ['equipment' => ['navigation']]],
    'buy now' => [['focus' => ['buy_now']], ['buy_now_price' => 2_000_000], ['buy_now_price' => null]],
    'ending today' => [['focus' => ['ending_today']], ['ends_at' => now()->addHours(5)], ['ends_at' => now()->addDays(3)]],
    'no reserve' => [['focus' => ['no_reserve']], ['reserve_price' => null], ['reserve_price' => 2_000_000]],
]);

test('focus "no bids yet" keeps only cars nobody bid on', function () {
    Auction::factory()->open()->create(['title' => 'Fresh']);
    $bid = Auction::factory()->open()->create(['title' => 'Bid on', 'current_price' => 1_100_000]);
    Bid::factory()->for($bid)->create(['user_id' => User::factory(), 'amount' => 1_100_000, 'bidder_no' => 1]);

    expect(catalogue(['focus' => ['no_bids']]))->toBe(['Fresh']);
});

test('option counts ignore their own group but respect the others', function () {
    Auction::factory()->open()->create(['fuel' => 'diesel', 'transmission' => 'manual']);
    Auction::factory()->open()->create(['fuel' => 'diesel', 'transmission' => 'automatic']);
    Auction::factory()->open()->create(['fuel' => 'petrol', 'transmission' => 'automatic']);

    $this->get(route('auctions.index', ['fuel' => ['diesel'], 'transmission' => ['automatic']]))
        ->assertInertia(fn (Assert $p) => $p
            ->where('facets.counts.fuel', ['diesel' => 1, 'petrol' => 1])
            ->where('facets.counts.transmission', ['automatic' => 1, 'manual' => 1])
            ->has('auctions.data', 1));
});

test('a single value still works and bad values are refused', function () {
    Auction::factory()->open()->create(['fuel' => 'electric', 'title' => 'EV']);

    expect(catalogue(['fuel' => 'electric']))->toBe(['EV']);
    $this->get(route('auctions.index', ['fuel' => ['jet'], 'focus' => ['vip'], 'damage' => 'maybe', 'country' => ['XX']]))
        ->assertSessionHasErrors(['fuel.0', 'focus.0', 'damage', 'country.0']);
});
