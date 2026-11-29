<?php

use App\Models\Auction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('watching toggles on and off', function () {
    $user = User::factory()->create();
    $auction = Auction::factory()->open()->create();

    $this->actingAs($user)->post(route('auctions.watch', $auction->id))->assertRedirect();
    $this->get(route('auctions.show', $auction->id))->assertInertia(fn (Assert $p) => $p->where('isWatching', true));
    $this->get(route('account.watchlist'))->assertInertia(fn (Assert $p) => $p->component('account/Watchlist')->where('auctions.0.id', $auction->id));

    $this->post(route('auctions.watch', $auction->id));
    $this->get(route('auctions.show', $auction->id))->assertInertia(fn (Assert $p) => $p->where('isWatching', false));
    $this->get(route('account.watchlist'))->assertInertia(fn (Assert $p) => $p->has('auctions', 0));
});

test('guests cannot watch and the seller cannot watch their own car', function () {
    $auction = Auction::factory()->open()->create();

    $this->post(route('auctions.watch', $auction->id))->assertRedirect(route('login'));
    $this->actingAs($auction->seller)->post(route('auctions.watch', $auction->id))->assertSessionHasErrors('watch');
});

test('watching an unknown auction is a 404', function () {
    $this->actingAs(User::factory()->create())->post(route('auctions.watch', 999))->assertNotFound();
});
