<?php

use App\Models\Auction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('English is the default and the locale is shared with the page', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $p) => $p->where('locale', 'en')->where('locales', ['en', 'ro']));
});

test('switching to Romanian is remembered for the session', function () {
    $this->post(route('locale.update'), ['locale' => 'ro'])->assertRedirect();

    $this->get(route('home'))->assertInertia(fn (Assert $p) => $p->where('locale', 'ro'));
    expect(app()->getLocale())->toBe('ro');
});

test('unknown locales are rejected', function () {
    $this->post(route('locale.update'), ['locale' => 'de'])->assertSessionHasErrors('locale');
    $this->get(route('home'))->assertInertia(fn (Assert $p) => $p->where('locale', 'en'));
});

test('server messages follow the chosen language', function () {
    $auction = Auction::factory()->open()->create(['starting_price' => 1_000_000]);
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('locale.update'), ['locale' => 'ro']);
    $this->actingAs($user)->post(route('auctions.bids.store', $auction->id), ['amount' => '9000'])
        ->assertSessionHasErrors(['amount' => 'Licitează cel puțin $10,000.']);
});

test('notifications are shown in the reader language, not the sender language', function () {
    $auction = Auction::factory()->open()->create(['starting_price' => 1_000_000, 'min_increment' => 10_000]);
    [$a, $b] = User::factory()->count(2)->create();

    $this->actingAs($a)->post(route('auctions.bids.store', $auction->id), ['amount' => '10000']);
    // $b bids in Romanian; $a reads in English.
    $this->actingAs($b)->post(route('locale.update'), ['locale' => 'ro']);
    $this->actingAs($b)->post(route('auctions.bids.store', $auction->id), ['amount' => '10100']);

    $this->withSession(['locale' => 'en'])->actingAs($a)->get(route('home'))
        ->assertInertia(fn (Assert $p) => $p->where('notifications.latest.0.message', "You've been outbid on {$auction->title}. Current bid \$10,100."));

    $this->withSession(['locale' => 'ro'])->actingAs($a)->get(route('home'))
        ->assertInertia(fn (Assert $p) => $p->where('notifications.latest.0.message', "Ai fost depășit la {$auction->title}. Oferta curentă \$10,100."));
});
