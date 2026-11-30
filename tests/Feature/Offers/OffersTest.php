<?php

use App\Interfaces\AuctionServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\Offer;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\AuctionWon;
use App\Notifications\OfferReceived;
use Inertia\Testing\AssertableInertia as Assert;

/** Ended at $11,000 against a $12,000 reserve, closed (not sold). Returns [auction, highest bidder]. */
function reserveNotMet(): array
{
    $bidder = User::factory()->create();
    $auction = Auction::factory()->ended()->create(['starting_price' => 1_000_000, 'reserve_price' => 1_200_000, 'current_price' => 1_100_000, 'leader_id' => $bidder->id]);
    Bid::factory()->for($auction)->create(['user_id' => $bidder->id, 'amount' => 1_100_000, 'bidder_no' => 1]);
    app(AuctionServiceInterface::class)->close($auction->id);

    return [$auction->fresh(), $bidder];
}

function offer(Auction $auction, User $user, string $dollars)
{
    return test()->actingAs($user)->post(route('auctions.offers.store', $auction->id), ['amount' => $dollars]);
}

test('the highest bidder offers more; the seller is told; the seller accepts and the car is sold', function () {
    [$auction, $bidder] = reserveNotMet();

    offer($auction, $bidder, '11500')->assertSessionHasNoErrors();
    expect($auction->seller->fresh()->notifications->pluck('type'))->toContain(OfferReceived::class);

    $this->actingAs($auction->seller)->post(route('offers.accept', Offer::sole()->id))->assertSessionHasNoErrors();

    $auction->refresh();
    expect($auction->only(['winner_id', 'current_price']))->toBe(['winner_id' => $bidder->id, 'current_price' => 1_150_000])
        ->and(Payment::sole()->only(['user_id', 'amount', 'status']))->toBe(['user_id' => $bidder->id, 'amount' => 1_150_000, 'status' => 'pending'])
        ->and(Offer::sole()->status)->toBe('accepted')
        ->and($bidder->fresh()->notifications->pluck('type'))->toContain(AuctionWon::class);
});

test('the seller counters, the bidder accepts the counter', function () {
    [$auction, $bidder] = reserveNotMet();
    offer($auction, $bidder, '11200');

    offer($auction, $auction->seller, '11800')->assertSessionHasNoErrors();
    expect(Offer::query()->orderBy('id')->pluck('status')->all())->toBe(['countered', 'pending']);

    $this->actingAs($bidder)->post(route('offers.accept', Offer::query()->latest('id')->value('id')))->assertSessionHasNoErrors();
    expect($auction->fresh()->current_price)->toBe(1_180_000);
});

test('amounts: buyer above their highest bid, seller at most the reserve; the buyer never learns the reserve', function () {
    [$auction, $bidder] = reserveNotMet();

    offer($auction, $bidder, '11000')->assertSessionHasErrors(['amount' => 'Offer more than $11,000.']);
    $this->actingAs($bidder)->get(route('auctions.show', $auction->id))->assertInertia(fn (Assert $p) => $p->where('negotiation.max', null));
    offer($auction, $auction->seller, '12500')->assertSessionHasErrors(['amount' => 'Offer between $11,001 and $12,000.']);
});

test('one pending offer at a time; you cannot accept or decline your own', function () {
    [$auction, $bidder] = reserveNotMet();
    offer($auction, $bidder, '11500');

    offer($auction, $bidder, '11600')->assertSessionHasErrors(['amount' => 'Wait for the answer to your offer.']);
    $this->actingAs($bidder)->post(route('offers.accept', Offer::sole()->id))->assertForbidden();
    $this->actingAs($bidder)->post(route('offers.decline', Offer::sole()->id))->assertForbidden();
});

test('declining ends the offer; either side may make a new one', function () {
    [$auction, $bidder] = reserveNotMet();
    offer($auction, $bidder, '11500');

    $this->actingAs($auction->seller)->post(route('offers.decline', Offer::sole()->id))->assertSessionHasNoErrors();
    offer($auction, $bidder, '11700')->assertSessionHasNoErrors();

    expect(Offer::query()->orderBy('id')->pluck('status')->all())->toBe(['declined', 'pending'])
        ->and($auction->fresh()->winner_id)->toBeNull();
});

test('only the seller and the highest bidder may negotiate, only within 24 hours', function () {
    [$auction, $bidder] = reserveNotMet();

    offer($auction, User::factory()->create(), '11500')->assertForbidden();

    offer($auction, $bidder, '11500');
    $this->travel(25)->hours();
    $this->actingAs($auction->seller)->post(route('offers.accept', Offer::sole()->id))
        ->assertSessionHasErrors(['offer' => 'The 24 hours to agree on a price are over.']);
    offer($auction, $bidder, '11600')->assertSessionHasErrors(['amount' => 'The 24 hours to agree on a price are over.']);

    expect($auction->fresh()->winner_id)->toBeNull();
});

test('sold auctions have no negotiation', function () {
    $winner = User::factory()->create();
    $sold = wonBy($winner);

    offer($sold, $winner, '13000')->assertForbidden();
});

test('the car page shows the negotiation only to the two parties', function () {
    [$auction, $bidder] = reserveNotMet();
    offer($auction, $bidder, '11500');

    $this->actingAs($auction->seller)->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->where('negotiation.role', 'seller')->where('negotiation.offers.0.amount', 1_150_000)
            ->where('negotiation.canRespond', true)->where('negotiation.max', 1_200_000));
    $this->actingAs(User::factory()->create())->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->where('negotiation', null));
});
