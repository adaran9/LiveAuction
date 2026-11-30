<?php

use App\Events\BidPlaced;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Support\Facades\Event;

/** Starting price $10,000, increment $100. */
function biddable(array $attributes = []): Auction
{
    return Auction::factory()->open()->create([
        'starting_price' => 1_000_000,
        'min_increment' => 10_000,
        ...$attributes,
    ]);
}

function bid(Auction $auction, User $user, string $dollars)
{
    return test()->actingAs($user)->from(route('auctions.show', $auction->id))
        ->post(route('auctions.bids.store', $auction->id), ['amount' => $dollars]);
}

test('guests are sent to login', function () {
    $auction = biddable();

    $this->post(route('auctions.bids.store', $auction->id), ['amount' => '10000'])->assertRedirect(route('login'));
});

test('first bid at the starting price is accepted and stored in cents', function () {
    $auction = biddable();
    $user = User::factory()->create();

    bid($auction, $user, '10000')->assertRedirect(route('auctions.show', $auction->id))->assertSessionHasNoErrors();

    expect($auction->fresh()->current_price)->toBe(1_000_000)
        ->and(Bid::sole()->only(['amount', 'user_id', 'bidder_no']))->toBe(['amount' => 1_000_000, 'user_id' => $user->id, 'bidder_no' => 1]);
});

test('first bid below the starting price is rejected with the minimum', function () {
    $auction = biddable();

    bid($auction, User::factory()->create(), '9999')->assertSessionHasErrors(['amount' => 'Bid at least $10,000.']);

    expect(Bid::count())->toBe(0)->and($auction->fresh()->current_price)->toBeNull();
});

test('later bids must beat the current price by the increment', function () {
    $auction = biddable();
    bid($auction, User::factory()->create(), '10000');
    $other = User::factory()->create();

    bid($auction, $other, '10000')->assertSessionHasErrors(['amount' => 'Bid at least $10,100.']);
    bid($auction, $other, '10099')->assertSessionHasErrors('amount');
    bid($auction, $other, '10100')->assertSessionHasNoErrors();

    expect($auction->fresh()->current_price)->toBe(1_010_000);
});

test('bids on an ended auction are rejected', function () {
    $auction = biddable();
    $this->travelTo($auction->ends_at);

    bid($auction, User::factory()->create(), '10000')->assertSessionHasErrors(['amount' => 'This auction has ended.']);
    expect(Bid::count())->toBe(0);
});

test('the seller cannot bid on their own car', function () {
    $auction = biddable();

    bid($auction, $auction->seller, '10000')->assertSessionHasErrors(['amount' => "You can't bid on your own car."]);
});

test('the highest bidder can raise their maximum without raising the price', function () {
    $auction = biddable();
    $user = User::factory()->create();
    bid($auction, $user, '10000');

    bid($auction, $user, '11000')->assertSessionHasNoErrors();
    bid($auction, $user, '10500')->assertSessionHasErrors(['amount' => 'Your maximum is already $11,000.']);

    expect($auction->fresh()->current_price)->toBe(1_000_000)->and(Bid::count())->toBe(1);
});

test('decimal and absurd amounts are rejected by validation', function (string $amount) {
    bid(biddable(), User::factory()->create(), $amount)->assertSessionHasErrors('amount');
    expect(Bid::count())->toBe(0);
})->with(['decimal' => '10000.50', 'too large' => '10000001', 'zero' => '0', 'text' => 'abc']);

test('BidPlaced is dispatched only for accepted bids, without identities', function () {
    Event::fake([BidPlaced::class]);
    $auction = biddable();
    $user = User::factory()->create();

    bid($auction, $user, '9000');
    Event::assertNotDispatched(BidPlaced::class);

    bid($auction, $user, '10000');
    Event::assertDispatched(BidPlaced::class, function (BidPlaced $event) use ($auction) {
        $payload = $event->broadcastWith();

        return $event->broadcastOn()[0]->name === "auctions.{$auction->id}"
            && $event->broadcastAs() === 'BidPlaced'
            && $payload['amount'] === 1_000_000
            && $payload['min_next_bid'] === 1_010_000
            && $payload['bidder_no'] === 1
            && $payload['bid_count'] === 1
            && isset($payload['ends_at'], $payload['created_at'])
            && ! array_intersect(['user_id', 'name', 'email'], array_keys($payload));
    });
});

test('an accepted bid is saved even when the broadcaster is down', function () {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.options.host' => '127.0.0.1',
        'broadcasting.connections.reverb.options.port' => 9,
        'broadcasting.connections.reverb.options.scheme' => 'http',
        'broadcasting.connections.reverb.options.useTLS' => false,
    ]);
    $auction = biddable();

    bid($auction, User::factory()->create(), '10000')->assertRedirect()->assertSessionHasNoErrors();

    expect(Bid::count())->toBe(1);
});

test('bidder labels are stable per auction: A, B, A -> 1, 2, 1', function () {
    $auction = biddable();
    [$a, $b] = User::factory()->count(2)->create();

    bid($auction, $a, '10000');
    bid($auction, $b, '10100');
    bid($auction, $a, '10200');

    expect(Bid::orderBy('amount')->pluck('bidder_no')->all())->toBe([1, 2, 1]);
});
