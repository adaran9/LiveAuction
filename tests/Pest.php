<?php

use App\Interfaces\AuctionServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Unit/Services');

/** Simulated card fields plus a delivery country; 4242… is approved, 4000 0000 0000 0002 is declined. */
function card(string $number = '4242 4242 4242 4242'): array
{
    return ['card_number' => $number, 'expiry' => '12/'.now()->addYears(3)->format('y'), 'cvc' => '123', 'destination_country' => 'RO'];
}

/** Buy-now form input: the price the buyer saw (whole dollars) plus a card. */
function buyNowInput(Auction $auction, string $number = '4242 4242 4242 4242'): array
{
    return ['price' => intdiv((int) $auction->buy_now_price, 100), ...card($number)];
}

/** Start $10,000, increment $100, reserve $12,000, buy now $15,000. */
function withReserve(array $attributes = []): Auction
{
    return Auction::factory()->open()->create([
        'starting_price' => 1_000_000,
        'min_increment' => 10_000,
        'reserve_price' => 1_200_000,
        'buy_now_price' => 1_500_000,
        ...$attributes,
    ]);
}

/** An ended auction won by $winner at $amount, closed through the service. */
function wonBy(User $winner, int $amount = 1_200_000, array $attributes = []): Auction
{
    $auction = Auction::factory()->ended()->create(['starting_price' => 1_000_000, ...$attributes]);
    Bid::factory()->for($auction)->create(['user_id' => $winner->id, 'amount' => $amount, 'bidder_no' => 1]);
    $auction->forceFill(['current_price' => $amount])->save();
    app(AuctionServiceInterface::class)->close($auction->id);

    return $auction->fresh();
}
