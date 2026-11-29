<?php

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/** Give $user a bid of $amount on $auction; $leader makes it the current price. */
function myBid(Auction $auction, User $user, int $amount, int $no = 1, bool $leader = true): void
{
    Bid::factory()->for($auction)->create(['user_id' => $user->id, 'amount' => $amount, 'bidder_no' => $no]);

    if ($leader) {
        $auction->forceFill(['current_price' => $amount])->save();
    }
}

test('guests are redirected from account pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['account.bids', 'account.auctions', 'account.watchlist']);

test('my bids are grouped: leading and outbid are active, then won and lost', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();

    $leading = Auction::factory()->open()->create(['title' => 'Leading']);
    myBid($leading, $me, 1_000_000);

    $outbid = Auction::factory()->open()->create(['title' => 'Outbid']);
    myBid($outbid, $me, 1_000_000);
    myBid($outbid, $other, 1_010_000, 2);

    $won = Auction::factory()->ended()->create(['title' => 'Won', 'closed_at' => now()]);
    myBid($won, $me, 1_000_000);
    $won->forceFill(['winner_id' => $me->id])->save();

    $lost = Auction::factory()->ended()->create(['title' => 'Lost', 'closed_at' => now()]);
    myBid($lost, $me, 1_000_000);
    myBid($lost, $other, 1_010_000, 2);
    $lost->forceFill(['winner_id' => $other->id])->save();

    Auction::factory()->open()->create(['title' => 'Not mine']);

    $this->actingAs($me)->get(route('account.bids'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->component('account/Bids')
            ->where('active', fn ($rows) => collect($rows)->pluck('status', 'title')->sortKeys()->all() === ['Leading' => 'leading', 'Outbid' => 'outbid'])
            ->where('won.0.title', 'Won')
            ->where('won.0.my_bid', 1_000_000)
            ->where('lost.0.title', 'Lost')
            ->has('won', 1)->has('lost', 1)
            ->missing('active.0.winner_id')->missing('active.0.reserve_price'));
});

test('an expired auction in my bids is closed lazily and lands in won', function () {
    $me = User::factory()->create();
    $auction = Auction::factory()->ended()->create(['title' => 'Just ended']);
    myBid($auction, $me, 1_000_000);

    $this->actingAs($me)->get(route('account.bids'))
        ->assertInertia(fn (Assert $p) => $p->where('won.0.title', 'Just ended')->has('active', 0));
});

test('my listings show bids count and outcome', function () {
    $seller = User::factory()->create();
    $active = Auction::factory()->for($seller, 'seller')->open()->create(['title' => 'Active']);
    myBid($active, User::factory()->create(), 1_000_000);
    $sold = Auction::factory()->for($seller, 'seller')->ended()->create(['title' => 'Sold', 'closed_at' => now(), 'current_price' => 1_200_000]);
    $sold->forceFill(['winner_id' => User::factory()->create()->id])->save();
    Auction::factory()->for($seller, 'seller')->ended()->create(['title' => 'Unsold', 'closed_at' => now()]);
    Auction::factory()->open()->create(['title' => 'Someone else']);

    $this->actingAs($seller)->get(route('account.auctions'))
        ->assertInertia(fn (Assert $p) => $p
            ->component('account/Listings')
            ->where('listings', fn ($rows) => collect($rows)->pluck('status', 'title')->sortKeys()->all() === ['Active' => 'active', 'Sold' => 'sold', 'Unsold' => 'unsold'])
            ->where('listings', fn ($rows) => collect($rows)->firstWhere('title', 'Active')['bids_count'] === 1));
});
