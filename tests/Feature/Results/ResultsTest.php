<?php

use App\Models\Auction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function closedAuction(string $make, string $model, int $price, bool $sold): Auction
{
    return Auction::factory()->ended()->create([
        'make' => $make, 'model' => $model, 'title' => "{$make} {$model}", 'current_price' => $price,
        'closed_at' => now()->subHour(), 'winner_id' => $sold ? User::factory()->create()->id : null,
    ]);
}

test('guests see ended auctions only: sold price or the highest bid when not sold', function () {
    closedAuction('BMW', 'X3', 3_000_000, true);
    closedAuction('BMW', 'X3', 2_500_000, false);
    Auction::factory()->open()->create(['make' => 'BMW', 'model' => 'X3']);

    $this->get(route('results.index'))->assertOk()->assertInertia(fn (Assert $p) => $p
        ->component('results/Index')
        ->has('results.data', 2)
        ->where('results.data.1.sold', true)->where('results.data.1.price', 3_000_000)
        ->where('results.data.0.sold', false)->where('results.data.0.price', 2_500_000)
        ->missing('results.data.0.winner_id'));
});

test('filter by make and model', function () {
    closedAuction('BMW', 'X3', 3_000_000, true);
    closedAuction('Audi', 'A4', 2_000_000, true);

    $this->get(route('results.index', ['make' => 'Audi']))->assertInertia(fn (Assert $p) => $p->has('results.data', 1)->where('results.data.0.make', 'Audi'))
        ->assertInertia(fn (Assert $p) => $p->where('makes', ['Audi', 'BMW']));
});

test('per-model market reference: count and median of sold prices only', function () {
    closedAuction('BMW', 'X3', 1_000_000, true);
    closedAuction('BMW', 'X3', 1_200_000, true);
    closedAuction('BMW', 'X3', 2_000_000, true);
    closedAuction('BMW', 'X3', 9_000_000, false);
    closedAuction('Audi', 'A4', 2_000_000, true);
    closedAuction('Audi', 'A4', 3_000_000, true);

    $this->get(route('results.index'))->assertInertia(fn (Assert $p) => $p
        ->where('models', [
            ['make' => 'BMW', 'model' => 'X3', 'sold' => 3, 'median' => 1_200_000],
            ['make' => 'Audi', 'model' => 'A4', 'sold' => 2, 'median' => 2_500_000],
        ]));
});
