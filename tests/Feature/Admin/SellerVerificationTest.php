<?php

use App\Models\Auction;
use App\Models\User;
use App\Models\VerificationRequest;
use Inertia\Testing\AssertableInertia as Assert;

function requestVerification(User $user, array $data = ['phone' => '+40 722 123 456', 'company' => 'Auto Pop SRL'])
{
    return test()->actingAs($user)->post(route('verification.store'), $data);
}

test('a seller asks to be verified once; the settings page shows the status', function () {
    $seller = User::factory()->create();

    requestVerification($seller)->assertSessionHasNoErrors();
    requestVerification($seller)->assertSessionHasErrors(['phone' => 'Your request is already waiting for review.']);
    requestVerification(User::factory()->create(), ['phone' => 'abc'])->assertSessionHasErrors('phone');

    $this->actingAs($seller)->get(route('verification.edit'))
        ->assertInertia(fn (Assert $p) => $p->component('settings/Verification')->where('verification.status', 'pending'));
});

test('the admin approves: the seller is verified and their listings carry the badge', function () {
    $seller = User::factory()->create();
    Auction::factory()->open()->create(['seller_id' => $seller->id, 'title' => 'Badge car']);
    requestVerification($seller);

    $this->actingAs(admin())->get(route('admin.verifications'))
        ->assertInertia(fn (Assert $p) => $p->component('admin/Verifications')->where('requests.0.phone', '+40 722 123 456')->where('requests.0.company', 'Auto Pop SRL'));
    $this->actingAs(admin())->post(route('admin.verifications.approve', VerificationRequest::sole()->id))->assertSessionHasNoErrors();

    expect($seller->fresh()->verified_at)->not->toBeNull();
    $this->get(route('auctions.index'))->assertInertia(fn (Assert $p) => $p->where('auctions.data.0.seller_verified', true));
    $this->get(route('auctions.show', Auction::sole()->id))->assertInertia(fn (Assert $p) => $p->where('sellerVerified', true));
    requestVerification($seller)->assertSessionHasErrors(['phone' => 'You are already a verified seller.']);
});

test('the admin rejects with a reason the seller sees; they can ask again', function () {
    $seller = User::factory()->create();
    requestVerification($seller);

    $this->actingAs(admin())->post(route('admin.verifications.reject', VerificationRequest::sole()->id), ['note' => 'Phone number does not answer'])
        ->assertSessionHasNoErrors();

    expect($seller->fresh()->verified_at)->toBeNull();
    $this->actingAs($seller)->get(route('verification.edit'))
        ->assertInertia(fn (Assert $p) => $p->where('verification.status', 'rejected')->where('verification.note', 'Phone number does not answer'));
    requestVerification($seller)->assertSessionHasNoErrors();
});

test('unverified sellers have no badge; only admins review', function () {
    Auction::factory()->open()->create();
    $seller = User::factory()->create();
    requestVerification($seller);

    $this->get(route('auctions.index'))->assertInertia(fn (Assert $p) => $p->where('auctions.data.0.seller_verified', false));
    $this->actingAs(User::factory()->create())->post(route('admin.verifications.approve', VerificationRequest::sole()->id))->assertForbidden();
});
