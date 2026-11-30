<?php

use App\Models\Auction;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

test('the seller records damages by body zone; buyers see them on the car page', function () {
    $seller = User::factory()->create();

    $this->actingAs($seller)->post(route('auctions.store'), listingInput(['damages' => [
        ['zone' => 'front_bumper', 'type' => 'scratch', 'severity' => 'minor', 'note' => 'Parking scuff'],
        ['zone' => 'rear_left_door', 'type' => 'dent', 'severity' => 'major', 'note' => null],
    ]]))->assertSessionHasNoErrors();

    $auction = Auction::sole();
    $this->get(route('auctions.show', $auction->id))->assertInertia(fn (Assert $p) => $p
        ->has('auction.damages', 2)
        ->where('auction.damages.0.zone', 'front_bumper')->where('auction.damages.0.note', 'Parking scuff')
        ->where('auction.damages.1.severity', 'major')
        ->has('options.damage_zone')->has('options.damage_type'));
});

test('unknown zones or types are refused', function () {
    $this->actingAs(User::factory()->create())->post(route('auctions.store'), listingInput(['damages' => [
        ['zone' => 'spoiler', 'type' => 'scratch', 'severity' => 'minor'],
    ]]))->assertSessionHasErrors('damages.0.zone');
});

test('editing replaces the damage list', function () {
    $seller = User::factory()->create();
    $this->actingAs($seller)->post(route('auctions.store'), listingInput(['damages' => [['zone' => 'hood', 'type' => 'paint', 'severity' => 'minor']]]));
    $auction = Auction::sole();

    $this->actingAs($seller)->put(route('auctions.update', $auction->id), [...listingInput(), 'images' => [], 'damages' => [['zone' => 'roof', 'type' => 'rust', 'severity' => 'major']]])
        ->assertSessionHasNoErrors();

    expect($auction->damages()->pluck('zone')->all())->toBe(['roof']);
});

test('logged-in viewers get the decoded VIN; guests get neither the VIN nor its decoding', function () {
    $auction = Auction::factory()->create(['vin' => 'WAUZZZF40MA000001', 'first_registration' => '2021-03-15']);

    $this->actingAs(User::factory()->create())->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $p) => $p->where('vin.maker', 'Audi')->where('vin.year', 2021)->where('vin.checkDigit', false));
    $this->app['auth']->forgetGuards();
    $this->get(route('auctions.show', $auction->id))->assertInertia(fn (Assert $p) => $p->where('vin', null));
});

test('the NHTSA lookup is server-side, cached per VIN, and logged-in only', function () {
    Http::fake(['vpic.nhtsa.dot.gov/*' => Http::response(['Results' => [[
        'Make' => 'AUDI', 'Model' => 'A4', 'ModelYear' => '2021', 'BodyClass' => 'Wagon', 'DisplacementL' => '2.0',
        'FuelTypePrimary' => 'Diesel', 'PlantCountry' => 'GERMANY',
    ]]])]);
    $auction = Auction::factory()->create(['vin' => 'WAUZZZF40MA000001']);
    $user = User::factory()->create();

    $this->getJson(route('auctions.vin', $auction->id))->assertUnauthorized();
    $this->actingAs($user)->getJson(route('auctions.vin', $auction->id))->assertOk()
        ->assertJson(['make' => 'AUDI', 'model' => 'A4', 'model_year' => '2021', 'body' => 'Wagon', 'engine_l' => '2.0', 'fuel' => 'Diesel', 'plant_country' => 'GERMANY']);
    $this->actingAs($user)->getJson(route('auctions.vin', $auction->id))->assertOk();

    Http::assertSentCount(1);
});

test('an NHTSA outage gives a clear message instead of an error page', function () {
    Http::fake(['vpic.nhtsa.dot.gov/*' => Http::response('down', 500)]);
    $auction = Auction::factory()->create(['vin' => 'WAUZZZF40MA000001']);

    $this->actingAs(User::factory()->create())->getJson(route('auctions.vin', $auction->id))
        ->assertStatus(503)->assertJson(['message' => 'The NHTSA service is not available right now.']);
});
