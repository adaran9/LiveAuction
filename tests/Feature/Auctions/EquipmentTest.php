<?php

use App\Models\Auction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the seller ticks equipment; buyers see it grouped on the car page', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('auctions.store'), listingInput(['equipment' => ['navigation', 'heated_seats', 'rear_camera']]))
        ->assertSessionHasNoErrors();

    $auction = Auction::sole();
    expect($auction->equipment)->toBe(['navigation', 'heated_seats', 'rear_camera']);

    $this->get(route('auctions.show', $auction->id))->assertInertia(fn (Assert $p) => $p
        ->where('auction.equipment', ['navigation', 'heated_seats', 'rear_camera'])
        ->where('options.equipment.0', ['value' => 'air_conditioning', 'label' => 'Air conditioning', 'group' => 'Comfort']));
});

test('unknown or repeated equipment is refused; none is fine', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('auctions.store'), listingInput(['equipment' => ['jetpack']]))->assertSessionHasErrors('equipment.0');
    $this->actingAs($user)->post(route('auctions.store'), listingInput(['equipment' => ['navigation', 'navigation']]))->assertSessionHasErrors('equipment.0');
    $this->actingAs($user)->post(route('auctions.store'), listingInput())->assertSessionHasNoErrors();

    expect(Auction::sole()->equipment)->toBe([]);
});
