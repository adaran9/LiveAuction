<?php

use App\Models\Auction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Unit/Services');

/** Simulated card fields; 4242… is approved, 4000 0000 0000 0002 is declined. */
function card(string $number = '4242 4242 4242 4242'): array
{
    return ['card_number' => $number, 'expiry' => '12/'.now()->addYears(3)->format('y'), 'cvc' => '123'];
}

/** Buy-now form input: the price the buyer saw (whole dollars) plus a card. */
function buyNowInput(Auction $auction, string $number = '4242 4242 4242 4242'): array
{
    return ['price' => intdiv((int) $auction->buy_now_price, 100), ...card($number)];
}
