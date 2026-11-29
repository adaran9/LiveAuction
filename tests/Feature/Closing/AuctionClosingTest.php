<?php

use App\Events\AuctionEnded;
use App\Interfaces\AuctionServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

/** An ended auction whose highest bid belongs to $leader (or no bids). */
function expired(?User $leader = null, ?int $amount = null, array $attributes = []): Auction
{
    $auction = Auction::factory()->create([
        'starting_price' => 1_000_000,
        'ends_at' => now()->subMinute(),
        ...$attributes,
    ]);

    if ($leader !== null) {
        Bid::factory()->for($auction)->create(['user_id' => $leader->id, 'amount' => $amount, 'bidder_no' => 1]);
        $auction->forceFill(['current_price' => $amount])->save();
    }

    return $auction;
}

function closeAll(): int
{
    return app(AuctionServiceInterface::class)->closeExpired();
}

test('only expired, unclosed auctions are closed', function () {
    $open = Auction::factory()->open()->create();
    $expired = expired();
    $already = expired(attributes: ['closed_at' => now()->subHour()]);
    $closedAt = $already->fresh()->closed_at;

    expect(closeAll())->toBe(1);

    expect($open->fresh()->closed_at)->toBeNull()
        ->and($expired->fresh()->closed_at)->not->toBeNull()
        ->and($already->fresh()->closed_at->equalTo($closedAt))->toBeTrue();
});

test('the highest bidder wins when there is no reserve or it is met exactly', function (?int $reserve) {
    $leader = User::factory()->create();
    $auction = expired($leader, 1_200_000, ['reserve_price' => $reserve]);

    closeAll();

    expect($auction->fresh()->winner_id)->toBe($leader->id);
})->with(['no reserve' => [null], 'reserve met exactly' => [1_200_000]]);

test('no winner below the reserve or without bids', function () {
    $below = expired(User::factory()->create(), 1_190_000, ['reserve_price' => 1_200_000]);
    $noBids = expired();

    closeAll();

    expect($below->fresh()->winner_id)->toBeNull()->and($below->fresh()->closed_at)->not->toBeNull()
        ->and($noBids->fresh()->winner_id)->toBeNull();
});

test('closing twice broadcasts AuctionEnded once, without identities', function () {
    Event::fake([AuctionEnded::class]);
    $sold = expired(User::factory()->create(), 1_200_000, ['reserve_price' => 1_100_000]);
    $unsold = expired(User::factory()->create(), 1_050_000, ['reserve_price' => 1_100_000]);

    closeAll();
    closeAll();

    Event::assertDispatchedTimes(AuctionEnded::class, 2);
    Event::assertDispatched(AuctionEnded::class, fn (AuctionEnded $e) => $e->auctionId === $sold->id
        && $e->broadcastWith() === ['final_price' => 1_200_000, 'sold' => true, 'reserve_met' => true]);
    Event::assertDispatched(AuctionEnded::class, fn (AuctionEnded $e) => $e->auctionId === $unsold->id
        && $e->broadcastWith() === ['final_price' => 1_050_000, 'sold' => false, 'reserve_met' => false]);
});

test('a bid in the last second extends the auction and closing right after leaves it open', function () {
    $this->travelTo(now()->startOfSecond());
    $auction = Auction::factory()->open()->create(['starting_price' => 1_000_000, 'ends_at' => now()->addSecond()]);

    $this->actingAs(User::factory()->create())->post(route('auctions.bids.store', $auction->id), ['amount' => '10000']);
    $this->travel(2)->seconds();

    expect(closeAll())->toBe(0)->and($auction->fresh()->closed_at)->toBeNull();
});

test('opening an expired auction closes it at once, so the winner sees it', function () {
    $leader = User::factory()->create();
    $auction = expired($leader, 1_200_000);

    $this->actingAs($leader)->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->where('ended', true)->where('isWinner', true));

    expect($auction->fresh()->winner_id)->toBe($leader->id);
});

test('auctions:close closes expired auctions and is scheduled every minute without overlap', function () {
    expired();
    expired();

    $this->artisan('auctions:close')->expectsOutput('Closed 2 auctions.')->assertSuccessful();

    $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command ?? '', 'auctions:close'));
    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->onOneServer)->toBeTrue();
});
