<?php

use App\Interfaces\BidServiceInterface;
use App\Models\Auction;
use App\Models\User;
use App\Services\BidService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->bids = app(BidServiceInterface::class);
});

test('the interface resolves to the service', function () {
    expect($this->bids)->toBeInstanceOf(BidService::class);
});

test('placeBid works in cents and returns the bid', function () {
    $auction = Auction::factory()->open()->create(['starting_price' => 500_000, 'min_increment' => 5_000]);

    $bid = $this->bids->placeBid($auction->id, User::factory()->create()->id, 500_000);

    expect($bid->amount)->toBe(500_000)->and($bid->bidder_no)->toBe(1);
});

test('placeBid rejects a too-low amount with a ValidationException on amount', function () {
    $auction = Auction::factory()->open()->create(['starting_price' => 500_000]);

    try {
        $this->bids->placeBid($auction->id, User::factory()->create()->id, 499_999);
        $this->fail('expected a rejection');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('amount');
    }
});
