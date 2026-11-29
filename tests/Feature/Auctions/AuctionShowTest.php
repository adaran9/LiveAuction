<?php

use App\Models\Auction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('open auction: not ended, server time for the countdown', function () {
    $this->travelTo(now()->startOfMinute());
    $auction = Auction::factory()->open()->create();

    $this->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('ended', false)
            ->where('isSeller', false)
            ->where('isWinner', false)
            ->where('serverNow', now()->toIso8601String()));
});

test('ended auction is marked as ended', function () {
    $auction = Auction::factory()->ended()->create();

    $this->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $page) => $page->where('ended', true)->where('canEdit', false));
});

test('the winner is told they won, others are not', function () {
    $winner = User::factory()->create();
    $auction = Auction::factory()->ended()->create(['current_price' => 1_500_000, 'closed_at' => now()]);
    $auction->forceFill(['winner_id' => $winner->id])->save();

    $this->actingAs($winner)->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $page) => $page->where('isWinner', true));

    $this->actingAs(User::factory()->create())->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $page) => $page->where('isWinner', false));
});

test('the winner identity is not exposed', function () {
    $auction = Auction::factory()->ended()->create();
    $auction->forceFill(['winner_id' => User::factory()->create()->id])->save();

    $this->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $page) => $page->missing('auction.winner'));
});

test('seller is recognised on their own auction', function () {
    $auction = Auction::factory()->open()->create();

    $this->actingAs($auction->seller)->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $page) => $page->where('isSeller', true));
});

test('after logging in from a car page the guest returns to that car', function () {
    $auction = Auction::factory()->open()->create();
    $user = User::factory()->create();

    $this->get(route('auctions.show', $auction->id))->assertOk();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('auctions.show', $auction->id));
});
