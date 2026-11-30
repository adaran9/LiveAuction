<?php

use App\Models\Auction;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ListingHidden;
use Inertia\Testing\AssertableInertia as Assert;

function reportListing(Auction $auction, User $user, string $reason = 'fraud', ?string $note = 'Price too good to be true')
{
    return test()->actingAs($user)->post(route('auctions.reports.store', $auction->id), ['reason' => $reason, 'note' => $note]);
}

test('a user reports a listing once; the seller cannot report their own', function () {
    $auction = Auction::factory()->open()->create();
    $user = User::factory()->create();

    reportListing($auction, $user)->assertSessionHasNoErrors();
    reportListing($auction, $user)->assertSessionHasErrors(['reason' => 'You already reported this listing.']);
    reportListing($auction, $auction->seller)->assertSessionHasErrors(['reason' => "You can't report your own listing."]);
    reportListing($auction, User::factory()->create(), 'spam')->assertSessionHasErrors('reason');

    expect(Report::sole()->only(['reason', 'note', 'status']))->toBe(['reason' => 'fraud', 'note' => 'Price too good to be true', 'status' => 'open']);
});

test('the admin sees open reports and can dismiss one', function () {
    $auction = Auction::factory()->open()->create(['title' => 'Suspicious']);
    reportListing($auction, User::factory()->create());

    $this->actingAs(admin())->get(route('admin.reports'))
        ->assertInertia(fn (Assert $p) => $p->component('admin/Reports')->where('reports.0.auction.title', 'Suspicious')->where('reports.0.reason', 'fraud'));

    $this->actingAs(admin())->post(route('admin.reports.dismiss', Report::sole()->id))->assertSessionHasNoErrors();
    expect(Report::sole()->status)->toBe('dismissed');
});

test('hiding a listing removes it everywhere, stops bids, tells the seller and closes its reports', function () {
    $auction = Auction::factory()->open()->create(['title' => 'Bad car']);
    Auction::factory()->open()->create(['title' => 'Good car']);
    reportListing($auction, User::factory()->create());

    $this->actingAs(admin())->post(route('admin.auctions.hide', $auction->id), ['reason' => 'Stolen photos'])->assertSessionHasNoErrors();

    expect(catalogue())->toBe(['Good car'])
        ->and(Report::sole()->status)->toBe('actioned')
        ->and($auction->seller->fresh()->notifications->pluck('type')->all())->toContain(ListingHidden::class);

    $this->actingAs(User::factory()->create())->get(route('auctions.show', $auction->id))->assertNotFound();
    $this->actingAs(User::factory()->create())->post(route('auctions.bids.store', $auction->id), ['amount' => '99999'])->assertSessionHasErrors('amount');
});

test('the seller and admins still open a hidden listing; the seller sees why', function () {
    $auction = Auction::factory()->open()->create(['hidden_at' => now(), 'hidden_reason' => 'Stolen photos']);

    $this->actingAs($auction->seller)->get(route('auctions.show', $auction->id))
        ->assertOk()->assertInertia(fn (Assert $p) => $p->where('auction.hidden_reason', 'Stolen photos'));
    $this->actingAs(admin())->get(route('admin.auctions'))->assertInertia(fn (Assert $p) => $p->where('auctions.data.0.hidden_reason', 'Stolen photos'));
    $this->actingAs(admin())->get(route('auctions.show', $auction->id))->assertOk();
});

test('restoring puts the listing back', function () {
    $auction = Auction::factory()->open()->create(['title' => 'Back', 'hidden_at' => now(), 'hidden_reason' => 'x']);

    $this->actingAs(admin())->post(route('admin.auctions.restore', $auction->id))->assertSessionHasNoErrors();

    expect(catalogue())->toBe(['Back']);
});

test('only admins moderate', function () {
    $auction = Auction::factory()->open()->create();

    $this->actingAs(User::factory()->create())->post(route('admin.auctions.hide', $auction->id), ['reason' => 'x'])->assertForbidden();
    expect($auction->fresh()->hidden_at)->toBeNull();
});
