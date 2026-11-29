<?php

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function placeBids(Auction $auction, array $bids): void
{
    foreach ($bids as [$user, $amount, $no]) {
        Bid::factory()->for($auction)->create(['user_id' => $user->id, 'amount' => $amount, 'bidder_no' => $no]);
    }
    $auction->forceFill(['current_price' => end($bids)[1]])->save();
}

test('the page lists bids newest-highest first, anonymised, with my label', function () {
    $auction = Auction::factory()->open()->create(['starting_price' => 1_000_000, 'min_increment' => 10_000]);
    [$a, $b] = User::factory()->count(2)->create();
    placeBids($auction, [[$a, 1_000_000, 1], [$b, 1_010_000, 2], [$a, 1_020_000, 1]]);

    $this->actingAs($a)->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('myBidderNo', 1)
            ->where('minNextBid', 1_030_000)
            ->where('bidCount', 3)
            ->where('bids.0', fn ($bid) => collect($bid)->keys()->sort()->values()->all() === ['amount', 'bidder_no', 'created_at'])
            ->where('bids.0.amount', 1_020_000)
            ->where('bids.1.bidder_no', 2));

    auth()->logout();

    $this->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $page) => $page->where('myBidderNo', null)->where('minNextBid', 1_030_000));
});

test('labels survive the deletion of a bidder on a closed auction', function () {
    $auction = Auction::factory()->ended()->create();
    [$a, $b] = User::factory()->count(2)->create();
    placeBids($auction, [[$a, 1_000_000, 1], [$b, 1_010_000, 2]]);
    $auction->forceFill(['closed_at' => now()])->save();

    $this->actingAs($a)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

    expect(Bid::orderBy('amount')->get(['user_id', 'bidder_no'])->toArray())
        ->toBe([['user_id' => null, 'bidder_no' => 1], ['user_id' => $b->id, 'bidder_no' => 2]]);
});

test('the leader of an auction that has not closed cannot delete the account', function () {
    $auction = Auction::factory()->ended()->create();
    $leader = User::factory()->create();
    placeBids($auction, [[$leader, 1_000_000, 1]]);

    $this->actingAs($leader)->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors('account');
    expect(User::find($leader->id))->not->toBeNull();
});

test('catalogue cards carry the bid count', function () {
    $auction = Auction::factory()->open()->create();
    placeBids($auction, [[User::factory()->create(), 1_000_000, 1]]);

    $this->get(route('auctions.index'))->assertInertia(fn (Assert $page) => $page->where('auctions.data.0.bids_count', 1));
});
