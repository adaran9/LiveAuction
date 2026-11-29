<?php

use App\Events\BidPlaced;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Support\Facades\Event;

function sniped(int $secondsLeft): Auction
{
    test()->travelTo(now()->startOfSecond());

    return Auction::factory()->open()->create([
        'starting_price' => 1_000_000,
        'min_increment' => 10_000,
        'ends_at' => now()->addSeconds($secondsLeft),
    ]);
}

test('a bid with more than a minute left does not move the end', function () {
    $auction = sniped(61);
    $endsAt = $auction->ends_at;

    $this->actingAs(User::factory()->create())->post(route('auctions.bids.store', $auction->id), ['amount' => '10000']);

    expect($auction->fresh()->ends_at->equalTo($endsAt))->toBeTrue();
});

test('a bid in the last minute resets the end to one minute from now and broadcasts it', function () {
    Event::fake([BidPlaced::class]);
    $auction = sniped(59);

    $this->actingAs(User::factory()->create())->post(route('auctions.bids.store', $auction->id), ['amount' => '10000']);

    $expected = now()->addSeconds(60);
    expect($auction->fresh()->ends_at->equalTo($expected))->toBeTrue();
    Event::assertDispatched(BidPlaced::class, fn (BidPlaced $e) => $e->broadcastWith()['ends_at'] === $expected->toIso8601String());
});

test('a closed auction takes no bids even if its end time has not passed', function () {
    $auction = sniped(300);
    $auction->forceFill(['closed_at' => now()])->save();

    $this->actingAs(User::factory()->create())
        ->post(route('auctions.bids.store', $auction->id), ['amount' => '10000'])
        ->assertSessionHasErrors('amount');

    expect(Bid::count())->toBe(0);
});
