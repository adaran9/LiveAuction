<?php

use App\Models\Auction;
use Inertia\Testing\AssertableInertia as Assert;

test('home shows up to six open auctions ending soonest and six newest', function () {
    Auction::factory()->ended()->create(['title' => 'Ended']);
    Auction::factory()->open()->count(7)->sequence(fn ($s) => ['title' => "Car {$s->index}", 'ends_at' => now()->addHours($s->index + 1), 'created_at' => now()->subHours($s->index)])->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('endingSoon', 6)
            ->where('endingSoon.0.title', 'Car 0')
            ->has('newest', 6)
            ->where('newest.0.title', 'Car 0')
            ->has('makes'));
});

test('home works with no auctions', function () {
    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('endingSoon', 0));
});
