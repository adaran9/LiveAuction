<?php

use App\Events\ReserveChanged;
use App\Models\User;
use Illuminate\Support\Facades\Event;

test('the seller lowers the reserve while the auction runs; buyers hear the new reserve state', function () {
    Event::fake([ReserveChanged::class]);
    $auction = withReserve(['current_price' => 1_100_000]);

    $this->actingAs($auction->seller)->patch(route('auctions.reserve', $auction->id), ['reserve_price' => '11000'])
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($auction->fresh()->reserve_price)->toBe(1_100_000);
    Event::assertDispatched(ReserveChanged::class, fn (ReserveChanged $e) => $e->broadcastOn()[0]->name === "auctions.{$auction->id}"
        && $e->broadcastWith() === ['reserve_met' => true]);
});

test('the seller can remove the reserve', function () {
    $auction = withReserve();

    $this->actingAs($auction->seller)->patch(route('auctions.reserve', $auction->id), ['reserve_price' => null])->assertSessionHasNoErrors();

    expect($auction->fresh()->reserve_price)->toBeNull();
});

test('the reserve can only go down, not below the starting price, and only while open', function () {
    $auction = withReserve();
    $seller = $auction->seller;

    $this->actingAs($seller)->patch(route('auctions.reserve', $auction->id), ['reserve_price' => '13000'])
        ->assertSessionHasErrors(['reserve_price' => 'The new reserve must be lower than the current one.']);
    $this->actingAs($seller)->patch(route('auctions.reserve', $auction->id), ['reserve_price' => '9000'])
        ->assertSessionHasErrors(['reserve_price' => 'The reserve cannot be lower than the starting price.']);

    $auction->forceFill(['ends_at' => now()->subSecond()])->save();
    $this->actingAs($seller)->patch(route('auctions.reserve', $auction->id), ['reserve_price' => '11000'])
        ->assertSessionHasErrors(['reserve_price' => 'This auction has ended.']);

    $none = withReserve(['reserve_price' => null]);
    $this->actingAs($none->seller)->patch(route('auctions.reserve', $none->id), ['reserve_price' => '11000'])
        ->assertSessionHasErrors(['reserve_price' => 'The new reserve must be lower than the current one.']);

    expect($auction->fresh()->reserve_price)->toBe(1_200_000);
});

test('only the seller may change the reserve', function () {
    $auction = withReserve();

    $this->patch(route('auctions.reserve', $auction->id), ['reserve_price' => '11000'])->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->patch(route('auctions.reserve', $auction->id), ['reserve_price' => '11000'])->assertForbidden();

    expect($auction->fresh()->reserve_price)->toBe(1_200_000);
});
