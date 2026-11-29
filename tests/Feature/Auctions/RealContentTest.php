<?php

use App\Interfaces\AuctionServiceInterface;
use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\Bid;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('home stats count live cars, bids in the last 24 hours and the next end', function () {
    $this->travelTo(now()->startOfSecond());
    $soon = Auction::factory()->open()->create(['ends_at' => now()->addMinutes(5)]);
    Auction::factory()->open()->create(['ends_at' => now()->addDays(2)]);
    Auction::factory()->ended()->create();
    Bid::factory()->for($soon)->create(['created_at' => now()->subHours(2)]);
    Bid::factory()->for($soon)->create(['created_at' => now()->subDays(2), 'bidder_no' => 2]);

    expect(app(AuctionServiceInterface::class)->stats())->toBe([
        'live' => 2,
        'bidsToday' => 1,
        'nextEndsAt' => $soon->ends_at->toIso8601String(),
    ]);
});

test('recently sold lists closed auctions with a winner, newest first, without identities', function () {
    $old = Auction::factory()->ended()->create(['title' => 'Old', 'closed_at' => now()->subDays(2), 'current_price' => 1_000_000]);
    $old->forceFill(['winner_id' => User::factory()->create()->id])->save();
    $new = Auction::factory()->ended()->create(['title' => 'New', 'closed_at' => now()->subHour(), 'current_price' => 2_000_000]);
    $new->forceFill(['winner_id' => User::factory()->create()->id])->save();
    Auction::factory()->ended()->create(['title' => 'Unsold', 'closed_at' => now()]);

    $sold = app(AuctionServiceInterface::class)->recentlySold(5);

    expect(array_column($sold, 'title'))->toBe(['New', 'Old'])
        ->and($sold[0])->toHaveKeys(['id', 'title', 'price', 'cover', 'closed_at'])
        ->and($sold[0])->not->toHaveKeys(['winner_id', 'seller_id']);
});

test('home and catalogue pass the banner data', function () {
    $next = Auction::factory()->open()->create(['ends_at' => now()->addMinutes(3)]);
    Auction::factory()->open()->create(['ends_at' => now()->addDays(3)]);

    $this->get(route('home'))->assertInertia(fn (Assert $p) => $p
        ->where('stats.live', 2)
        ->has('recentlySold')
        ->where('serverNow', fn ($v) => is_string($v)));

    $this->get(route('auctions.index'))->assertInertia(fn (Assert $p) => $p
        ->where('endingNext.id', $next->id)
        ->where('serverNow', fn ($v) => is_string($v)));
});

test('photo credits are shown with the images', function () {
    $auction = Auction::factory()->open()->create();
    AuctionImage::factory()->for($auction)->create([
        'credit' => 'Alexander Migl · CC BY-SA 4.0',
        'credit_url' => 'https://commons.wikimedia.org/wiki/File:Example.jpg',
    ]);

    $this->get(route('auctions.show', $auction->id))->assertInertia(fn (Assert $p) => $p
        ->where('auction.images.0.credit', 'Alexander Migl · CC BY-SA 4.0')
        ->where('auction.images.0.credit_url', 'https://commons.wikimedia.org/wiki/File:Example.jpg'));
});
