<?php

use App\Events\BidPlaced;
use App\Interfaces\AuctionServiceInterface;
use App\Interfaces\BidServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use App\Notifications\Outbid;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

/** Sets a maximum (dollars) through the service; returns the service result. */
function maxBid(Auction $auction, User $user, int $dollars): array
{
    return app(BidServiceInterface::class)->placeBid($auction->id, $user->id, $dollars * 100);
}

/** Visible history, oldest first: [dollars, user id]. */
function history(Auction $auction): array
{
    return Bid::query()->where('auction_id', $auction->id)->orderBy('amount')->get()
        ->map(fn (Bid $b) => [intdiv($b->amount, 100), $b->user_id])->all();
}

test('a lone maximum without a reserve opens at the starting price', function () {
    $auction = withReserve(['reserve_price' => null]);
    $a = User::factory()->create();

    expect(maxBid($auction, $a, 11_000))->toBe(['price' => 1_000_000, 'leading' => true])
        ->and($auction->fresh()->only(['current_price', 'leader_id']))->toBe(['current_price' => 1_000_000, 'leader_id' => $a->id]);
});

test('a maximum reaching the reserve jumps the price to the reserve; below it, to the maximum', function () {
    $above = withReserve();
    maxBid($above, User::factory()->create(), 13_000);
    $below = withReserve();
    maxBid($below, User::factory()->create(), 11_000);

    expect($above->fresh()->current_price)->toBe(1_200_000)
        ->and($below->fresh()->current_price)->toBe(1_100_000);
});

test('a lower maximum is outbid automatically by the leader, one increment above it', function () {
    $auction = withReserve(['reserve_price' => null]);
    [$a, $b] = User::factory()->count(2)->create();
    maxBid($auction, $a, 11_000);

    expect(maxBid($auction, $b, 10_500))->toBe(['price' => 1_060_000, 'leading' => false])
        ->and(history($auction))->toBe([[10_000, $a->id], [10_500, $b->id], [10_600, $a->id]])
        ->and($auction->fresh()->leader_id)->toBe($a->id);
});

test('a higher maximum takes the lead at one increment above the old maximum; the old leader is told', function () {
    $auction = withReserve(['reserve_price' => null]);
    [$a, $c] = User::factory()->count(2)->create();
    maxBid($auction, $a, 11_000);

    expect(maxBid($auction, $c, 12_000))->toBe(['price' => 1_110_000, 'leading' => true])
        ->and(history($auction))->toBe([[10_000, $a->id], [11_000, $a->id], [11_100, $c->id]])
        ->and($a->fresh()->notifications->pluck('type')->all())->toBe([Outbid::class]);
});

test('equal maximums: the earlier one leads at that amount, and wins at close', function () {
    $auction = withReserve(['reserve_price' => null]);
    [$a, $d] = User::factory()->count(2)->create();
    maxBid($auction, $a, 11_000);

    expect(maxBid($auction, $d, 11_000))->toBe(['price' => 1_100_000, 'leading' => false])
        ->and($auction->fresh()->leader_id)->toBe($a->id);

    $this->travelTo($auction->ends_at->addSecond());
    app(AuctionServiceInterface::class)->close($auction->id);
    expect($auction->fresh()->winner_id)->toBe($a->id);
});

test('a new maximum must reach the minimum next bid and stay under buy now', function () {
    $auction = withReserve();
    maxBid($auction, User::factory()->create(), 10_000);

    expect(fn () => maxBid($auction, User::factory()->create(), 10_050))->toThrow(ValidationException::class, 'Bid at least $10,100.')
        ->and(fn () => maxBid($auction, User::factory()->create(), 15_000))->toThrow(ValidationException::class, 'Use Buy now to get it for $15,000.');
});

test('a price change in the last minute extends the auction; only one event with the new rows', function () {
    Event::fake([BidPlaced::class]);
    $auction = withReserve(['reserve_price' => null, 'ends_at' => now()->addSeconds(20)]);
    [$a, $b] = User::factory()->count(2)->create();
    maxBid($auction, $a, 11_000);
    maxBid($auction, $b, 10_500);

    expect($auction->fresh()->ends_at->greaterThan(now()->addSeconds(55)))->toBeTrue();
    Event::assertDispatchedTimes(BidPlaced::class, 2);
    Event::assertDispatched(BidPlaced::class, fn (BidPlaced $e) => $e->broadcastWith()['amount'] === 1_060_000
        && array_column($e->broadcastWith()['rows'], 'amount') === [1_050_000, 1_060_000]);
});

test('raising your own maximum changes nothing others can see', function () {
    Event::fake([BidPlaced::class]);
    $auction = withReserve(['reserve_price' => null]);
    $a = User::factory()->create();
    maxBid($auction, $a, 11_000);
    maxBid($auction, $a, 14_000);

    Event::assertDispatchedTimes(BidPlaced::class, 1);
    expect($auction->fresh()->current_price)->toBe(1_000_000);
});

test('maximums never reach other viewers; you see only your own', function () {
    $auction = withReserve(['reserve_price' => null]);
    [$a, $b] = User::factory()->count(2)->create();
    maxBid($auction, $a, 14_000);

    $this->actingAs($a)->get(route('auctions.show', $auction->id))->assertInertia(fn (Assert $p) => $p->where('myMax', 1_400_000));
    $page = $this->actingAs($b)->get(route('auctions.show', $auction->id))->assertInertia(fn (Assert $p) => $p->where('myMax', null));
    expect($page->getContent())->not->toContain('1400000');
});

test('a bid from before proxy bidding counts as that bidder\'s maximum', function () {
    $auction = withReserve(['reserve_price' => null, 'current_price' => 1_050_000]);
    $old = User::factory()->create();
    Bid::factory()->for($auction)->create(['user_id' => $old->id, 'amount' => 1_050_000, 'bidder_no' => 1]);
    $new = User::factory()->create();

    expect(maxBid($auction, $new, 12_000))->toBe(['price' => 1_060_000, 'leading' => true]);
});
