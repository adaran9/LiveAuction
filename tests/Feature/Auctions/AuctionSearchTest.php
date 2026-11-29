<?php

use App\Models\Auction;
use App\Models\AuctionImage;
use Inertia\Testing\AssertableInertia as Assert;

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
        ->assertInertia(function (Assert $page) use (&$titles) {
            $titles = collect($page->toArray()['props']['auctions']['data'])->pluck('title')->all();
        });

    return $titles;
}

test('catalogue lists only open auctions', function () {
    Auction::factory()->open()->create(['title' => 'Open']);
    Auction::factory()->ended()->create(['title' => 'Ended']);

    expect(catalogue())->toBe(['Open']);
});

test('each filter narrows the results', function (array $query, array $match, array $miss) {
    Auction::factory()->open()->create([...$match, 'title' => 'Match']);
    Auction::factory()->open()->create([...$miss, 'title' => 'Miss']);

    expect(catalogue($query))->toBe(['Match']);
})->with([
    'make' => [['make' => 'BMW'], ['make' => 'BMW'], ['make' => 'Audi']],
    'model' => [['make' => 'BMW', 'model' => 'X3'], ['make' => 'BMW', 'model' => 'X3'], ['make' => 'BMW', 'model' => 'X5']],
    'fuel' => [['fuel' => 'electric'], ['fuel' => 'electric'], ['fuel' => 'diesel']],
    'transmission' => [['transmission' => 'manual'], ['transmission' => 'manual'], ['transmission' => 'automatic']],
    'body type' => [['body_type' => 'suv'], ['body_type' => 'suv'], ['body_type' => 'van']],
    'year from' => [['year_from' => 2020], ['first_registration' => '2021-06-01'], ['first_registration' => '2019-12-31']],
    'year to' => [['year_to' => 2019], ['first_registration' => '2019-12-31'], ['first_registration' => '2020-01-01']],
    'mileage max' => [['mileage_max' => 50000], ['mileage_km' => 50000], ['mileage_km' => 50001]],
    'price max in dollars' => [['price_max' => 10000], ['starting_price' => 1_000_000], ['starting_price' => 1_000_100]],
    'price max uses the current bid' => [['price_max' => 10000], ['starting_price' => 500_000, 'current_price' => 900_000], ['starting_price' => 500_000, 'current_price' => 1_100_000]],
]);

test('sorts the catalogue', function (?string $sort, array $expected) {
    Auction::factory()->open()->create(['title' => 'A', 'ends_at' => now()->addDays(3), 'starting_price' => 300_000, 'mileage_km' => 20_000, 'created_at' => now()->subDays(3)]);
    Auction::factory()->open()->create(['title' => 'B', 'ends_at' => now()->addDays(1), 'starting_price' => 100_000, 'current_price' => 500_000, 'mileage_km' => 90_000, 'created_at' => now()->subDays(1)]);
    Auction::factory()->open()->create(['title' => 'C', 'ends_at' => now()->addDays(2), 'starting_price' => 200_000, 'mileage_km' => 50_000, 'created_at' => now()->subDays(2)]);

    expect(catalogue($sort === null ? [] : ['sort' => $sort]))->toBe($expected);
})->with([
    'default is ending soonest' => [null, ['B', 'C', 'A']],
    'newest' => ['newest', ['B', 'C', 'A']],
    'price low to high uses the current bid' => ['price_asc', ['C', 'A', 'B']],
    'price high to low' => ['price_desc', ['B', 'A', 'C']],
    'lowest mileage' => ['mileage_asc', ['A', 'C', 'B']],
    'unknown sort falls back to ending soonest' => ['hacker', ['B', 'C', 'A']],
]);

test('invalid filter values are rejected', function () {
    $this->get(route('auctions.index', ['fuel' => 'steam']))->assertSessionHasErrors('fuel');
});

test('pagination links keep the filters', function () {
    Auction::factory()->open()->count(25)->create(['make' => 'BMW']);

    $this->get(route('auctions.index', ['make' => 'BMW']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auctions.total', 25)
            ->where('auctions.next_page_url', fn (string $url) => str_contains($url, 'make=BMW')));
});

test('facets list makes of open auctions and models of the chosen make', function () {
    Auction::factory()->open()->create(['make' => 'BMW', 'model' => 'X3']);
    Auction::factory()->open()->create(['make' => 'BMW', 'model' => 'X1']);
    Auction::factory()->open()->create(['make' => 'Audi', 'model' => 'A4']);
    Auction::factory()->ended()->create(['make' => 'Fiat', 'model' => 'Panda']);

    $this->get(route('auctions.index', ['make' => 'BMW']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('facets.makes', ['Audi', 'BMW'])
            ->where('facets.models', ['X1', 'X3'])
            ->where('filters.make', 'BMW'));
});

test('catalogue items carry only the cover photo', function () {
    $auction = Auction::factory()->open()->create();
    AuctionImage::factory()->for($auction)->create(['position' => 1, 'path' => 'second.jpg']);
    AuctionImage::factory()->for($auction)->create(['position' => 0, 'path' => 'cover.jpg']);

    $this->get(route('auctions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auctions.data.0.cover.path', 'cover.jpg')
            ->missing('auctions.data.0.images'));
});
