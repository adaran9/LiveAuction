<?php

use App\Models\Auction;
use App\Models\User;

test('user with an active auction cannot delete the account', function () {
    $user = User::factory()->create();
    Auction::factory()->for($user, 'seller')->open()->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors('account');

    $this->assertAuthenticated();
    expect(User::find($user->id))->not->toBeNull();
});

test('closed auctions stay with a deleted seller when the account is deleted', function () {
    $user = User::factory()->create();
    $auction = Auction::factory()->for($user, 'seller')->ended()->create(['closed_at' => now()]);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    $this->assertGuest();
    expect(User::find($user->id))->toBeNull()
        ->and($auction->fresh()->seller_id)->toBeNull();
});
