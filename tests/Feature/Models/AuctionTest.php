<?php

use App\Enums\BodyType;
use App\Enums\Fuel;
use App\Enums\Transmission;
use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\User;
use Carbon\CarbonImmutable;

test('open state ends in the future and is not closed', function () {
    $auction = Auction::factory()->open()->create();

    expect($auction->ends_at->isFuture())->toBeTrue()
        ->and($auction->closed_at)->toBeNull()
        ->and($auction->current_price)->toBeNull()
        ->and($auction->winner_id)->toBeNull();
});

test('ended state ended in the past', function () {
    expect(Auction::factory()->ended()->create()->ends_at->isPast())->toBeTrue();
});

test('casts car specs to enums, dates and integers', function () {
    $auction = Auction::factory()->create()->fresh();

    expect($auction->fuel)->toBeInstanceOf(Fuel::class)
        ->and($auction->transmission)->toBeInstanceOf(Transmission::class)
        ->and($auction->body_type)->toBeInstanceOf(BodyType::class)
        ->and($auction->ends_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and($auction->first_registration)->toBeInstanceOf(CarbonImmutable::class)
        ->and($auction->starting_price)->toBeInt()
        ->and($auction->min_increment)->toBeInt()
        ->and($auction->mileage_km)->toBeInt()
        ->and($auction->damaged)->toBeBool();
});

test('prices are stored as integer cents', function () {
    $auction = Auction::factory()->create(['starting_price' => 1_250_000]);

    expect($auction->fresh()->starting_price)->toBe(1_250_000);
});

test('belongs to a seller and optionally a winner', function () {
    $seller = User::factory()->create();
    $winner = User::factory()->create();

    $auction = Auction::factory()->for($seller, 'seller')->create(['winner_id' => $winner->id]);

    expect($auction->seller->is($seller))->toBeTrue()
        ->and($auction->winner->is($winner))->toBeTrue();
});

test('images are ordered by position', function () {
    $auction = Auction::factory()->create();
    AuctionImage::factory()->for($auction)->create(['position' => 2, 'path' => 'b.jpg']);
    AuctionImage::factory()->for($auction)->create(['position' => 0, 'path' => 'a.jpg']);
    AuctionImage::factory()->for($auction)->create(['position' => 1, 'path' => 'c.jpg']);

    expect($auction->images->pluck('path')->all())->toBe(['a.jpg', 'c.jpg', 'b.jpg']);
});

test('deleting an auction deletes its image rows', function () {
    $auction = Auction::factory()->has(AuctionImage::factory()->count(3), 'images')->create();

    $auction->delete();

    expect(AuctionImage::count())->toBe(0);
});
