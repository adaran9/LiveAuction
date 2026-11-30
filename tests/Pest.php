<?php

use App\Interfaces\AuctionServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Unit/Services', 'Browser');

// Browser tests fail fast (10 s) instead of waiting forever for a missing element.
pest()->browser()->timeout(10_000);

/** Simulated card fields plus a delivery country; 4242… is approved, 4000 0000 0000 0002 is declined. */
function card(string $number = '4242 4242 4242 4242'): array
{
    return ['card_number' => $number, 'expiry' => '12/'.now()->addYears(3)->format('y'), 'cvc' => '123', 'destination_country' => 'RO'];
}

/** Buy-now form input: the price the buyer saw (whole dollars) plus a card. */
function buyNowInput(Auction $auction, string $number = '4242 4242 4242 4242'): array
{
    return ['price' => intdiv((int) $auction->buy_now_price, 100), ...card($number)];
}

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

/** An ended auction won by $winner at $amount, closed through the service. */
function wonBy(User $winner, int $amount = 1_200_000, array $attributes = []): Auction
{
    $auction = Auction::factory()->ended()->create(['starting_price' => 1_000_000, ...$attributes]);
    Bid::factory()->for($auction)->create(['user_id' => $winner->id, 'amount' => $amount, 'bidder_no' => 1]);
    $auction->forceFill(['current_price' => $amount])->save();
    app(AuctionServiceInterface::class)->close($auction->id);

    return $auction->fresh();
}

/** Valid input for the sell form (whole dollars, as the browser sends it). */
function listingInput(array $overrides = []): array
{
    Storage::fake('public');

    return array_merge([
        'description' => 'Fine.', 'make' => 'Audi', 'model' => 'A4', 'first_registration' => '2021-03-15',
        'mileage_km' => '84000', 'fuel' => 'diesel', 'transmission' => 'automatic', 'power_kw' => '120',
        'body_type' => 'estate', 'color' => 'Grey', 'doors' => '5', 'seats' => '5', 'location' => 'Cluj', 'country' => 'RO',
        'starting_price' => '10000', 'min_increment' => '100', 'ends_at' => now()->addDays(3)->toIso8601String(),
        'images' => [UploadedFile::fake()->image('a.jpg')],
    ], $overrides);
}

/**
 * Titles of the auctions on the catalogue page for the given query.
 *
 * @return list<string>
 */
function catalogue(array $query = []): array
{
    $titles = [];

    test()->get(route('auctions.index', $query))
        ->assertOk()
        ->assertInertia(function (AssertableInertia $page) use (&$titles) {
            $titles = collect($page->toArray()['props']['auctions']['data'])->pluck('title')->all();
        });

    return $titles;
}

function admin(): User
{
    return User::factory()->create(['is_admin' => true]);
}
