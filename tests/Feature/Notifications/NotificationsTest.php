<?php

use App\Interfaces\AuctionServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use App\Models\WatchlistItem;
use App\Notifications\AuctionResult;
use App\Notifications\AuctionWon;
use App\Notifications\Outbid;
use App\Notifications\PaymentReceived;
use App\Notifications\WatchedEndingSoon;
use Inertia\Testing\AssertableInertia as Assert;

function placeAs(User $user, Auction $auction, string $dollars): void
{
    test()->actingAs($user)->post(route('auctions.bids.store', $auction->id), ['amount' => $dollars]);
}

function typesOf(User $user): array
{
    return $user->fresh()->notifications->pluck('type')->all();
}

test('the previous leader is told they were outbid; nobody else is', function () {
    $auction = Auction::factory()->open()->create(['starting_price' => 1_000_000, 'min_increment' => 10_000]);
    [$a, $b] = User::factory()->count(2)->create();

    placeAs($a, $auction, '10000');
    expect(typesOf($a))->toBe([]);

    placeAs($b, $auction, '10100');
    expect(typesOf($a))->toBe([Outbid::class])
        ->and(typesOf($b))->toBe([])
        ->and($a->fresh()->notifications->first()->data)->toMatchArray([
            'auction_id' => $auction->id,
            'key' => "You've been outbid on :title. Current bid :amount.",
            'replace' => ['title' => $auction->title, 'amount' => '$10,100'],
        ]);
});

test('closing tells the winner they won and the seller it sold', function () {
    $auction = Auction::factory()->ended()->create(['starting_price' => 1_000_000]);
    $winner = User::factory()->create();
    Bid::factory()->for($auction)->create(['user_id' => $winner->id, 'amount' => 1_200_000, 'bidder_no' => 1]);
    $auction->forceFill(['current_price' => 1_200_000])->save();

    app(AuctionServiceInterface::class)->closeExpired();

    expect(typesOf($winner))->toBe([AuctionWon::class])
        ->and(typesOf($auction->seller))->toBe([AuctionResult::class])
        ->and($auction->seller->fresh()->notifications->first()->data['replace'])->toBe(['title' => $auction->title, 'amount' => '$12,000']);
});

test('an unsold auction tells only the seller', function () {
    $auction = Auction::factory()->ended()->create(['reserve_price' => 2_000_000]);
    $bidder = User::factory()->create();
    Bid::factory()->for($auction)->create(['user_id' => $bidder->id, 'amount' => 1_500_000, 'bidder_no' => 1]);
    $auction->forceFill(['current_price' => 1_500_000])->save();

    app(AuctionServiceInterface::class)->closeExpired();

    expect(typesOf($bidder))->toBe([])
        ->and($auction->seller->fresh()->notifications->first()->data['key'])->toBe(':title ended without a sale.');
});

test('buy now notifies the buyer and the seller', function () {
    $auction = Auction::factory()->open()->create(['buy_now_price' => 2_000_000]);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)->post(route('auctions.buy-now', $auction->id), buyNowInput($auction));

    expect(typesOf($buyer))->toBe([AuctionWon::class])
        ->and(typesOf($auction->seller))->toEqualCanonicalizing([AuctionResult::class, PaymentReceived::class]);
});

test('watchers hear once when a car has less than 15 minutes left', function () {
    $soon = Auction::factory()->open()->create(['ends_at' => now()->addMinutes(10)]);
    $later = Auction::factory()->open()->create(['ends_at' => now()->addMinutes(30)]);
    $watcher = User::factory()->create();
    WatchlistItem::create(['user_id' => $watcher->id, 'auction_id' => $soon->id]);
    WatchlistItem::create(['user_id' => $watcher->id, 'auction_id' => $later->id]);

    $this->artisan('auctions:remind')->assertSuccessful();
    $this->artisan('auctions:remind')->assertSuccessful();

    expect(typesOf($watcher))->toBe([WatchedEndingSoon::class])
        ->and($watcher->fresh()->notifications->first()->data['auction_id'])->toBe($soon->id);
});

test('notification data never carries other users identities', function () {
    $auction = Auction::factory()->open()->create(['starting_price' => 1_000_000, 'min_increment' => 10_000]);
    [$a, $b] = User::factory()->count(2)->create();
    placeAs($a, $auction, '10000');
    placeAs($b, $auction, '10100');

    $data = $a->fresh()->notifications->first()->data;
    expect(array_keys($data))->toEqualCanonicalizing(['auction_id', 'title', 'key', 'replace'])
        ->and(json_encode($data))->not->toContain($b->name);
});

test('the bell shows the unread count and the latest; opening marks them read', function () {
    $auction = Auction::factory()->open()->create(['starting_price' => 1_000_000, 'min_increment' => 10_000]);
    [$a, $b] = User::factory()->count(2)->create();
    placeAs($a, $auction, '10000');
    placeAs($b, $auction, '10100');

    $this->actingAs($a)->get(route('home'))
        ->assertInertia(fn (Assert $p) => $p->where('notifications.unread', 1)->has('notifications.latest', 1)
            ->where('notifications.latest.0.url', route('auctions.show', $auction->id, false)));

    $this->actingAs($a)->post(route('notifications.read'))->assertRedirect();

    $this->actingAs($a)->get(route('home'))->assertInertia(fn (Assert $p) => $p->where('notifications.unread', 0));
});

test('guests get no notifications prop and cannot mark anything read', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $p) => $p->where('notifications', null));
    $this->post(route('notifications.read'))->assertRedirect(route('login'));
});

test('notifications are also broadcast to the reader private channel, without identities', function () {
    $notification = new Outbid(7, 'BMW X3', 1_010_000);
    $user = User::factory()->create();

    expect($notification->via($user))->toBe(['database', 'broadcast'])
        ->and($notification->toBroadcast($user)->data)->toBe(['auction_id' => 7]);
});
