<?php

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
});

/**
 * Valid form input as the browser sends it: prices in whole dollars, as strings.
 *
 * @return array<string, mixed>
 */
function auctionInput(array $overrides = []): array
{
    return array_merge([
        'title' => '',
        'description' => 'One owner, full service history.',
        'make' => 'Audi',
        'model' => 'A4 Avant',
        'variant' => '35 TDI Business',
        'first_registration' => '2021-03-15',
        'mileage_km' => '84000',
        'fuel' => 'diesel',
        'transmission' => 'automatic',
        'power_kw' => '120',
        'engine_cc' => '1968',
        'body_type' => 'estate',
        'color' => 'Grey',
        'doors' => '5',
        'seats' => '5',
        'vin' => 'WAUZZZF40MA000001',
        'location' => 'Cluj-Napoca',
        'country' => 'RO',
        'damaged' => '0',
        'starting_price' => '12500',
        'min_increment' => '100',
        'ends_at' => now()->addDays(3)->toIso8601String(),
        'images' => [UploadedFile::fake()->image('front.jpg'), UploadedFile::fake()->image('back.jpg')],
    ], $overrides);
}

// --- read (public) ---

test('guests can see the auction list', function () {
    Auction::factory()->count(2)->create();

    $this->get(route('auctions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auctions/Index')->has('auctions.data', 2));
});

test('guests can see an auction without its VIN', function () {
    $auction = Auction::factory()->create();

    $this->get(route('auctions.show', $auction->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auctions/Show')
            ->where('auction.id', $auction->id)
            ->missing('auction.vin')
            ->where('canEdit', false));
});

test('logged in users see the VIN', function () {
    $auction = Auction::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('auctions.show', $auction->id))
        ->assertInertia(fn (Assert $page) => $page->where('auction.vin', $auction->vin));
});

test('unknown auction is a 404', function () {
    $this->get(route('auctions.show', 999))->assertNotFound();
});

// --- create / store ---

test('guests are redirected to login from create and store', function () {
    $this->get(route('auctions.create'))->assertRedirect(route('login'));
    $this->post(route('auctions.store'), auctionInput())->assertRedirect(route('login'));
});

test('create page renders with enum options', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('auctions.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auctions/Create')->has('options.fuel')->has('options.transmission')->has('options.body_type'));
});

test('store converts whole dollars to cents and saves images on the public disk', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('auctions.store'), auctionInput());

    $auction = Auction::sole();
    $response->assertRedirect(route('auctions.show', $auction->id));

    expect($auction->starting_price)->toBe(1_250_000)
        ->and($auction->min_increment)->toBe(10_000)
        ->and($auction->seller_id)->toBe($user->id)
        ->and($auction->title)->toBe('Audi A4 Avant 35 TDI Business')
        ->and($auction->images)->toHaveCount(2)
        ->and($auction->images->pluck('position')->all())->toBe([0, 1]);

    $auction->images->each(fn (AuctionImage $image) => Storage::disk('public')->assertExists($image->path));
});

test('store rejects decimal dollar amounts', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('auctions.store'), auctionInput(['starting_price' => '12500.50']))
        ->assertSessionHasErrors('starting_price');

    expect(Auction::count())->toBe(0);
});

test('store requires at least one image', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('auctions.store'), auctionInput(['images' => []]))
        ->assertSessionHasErrors('images');
});

test('store rejects more than 12 images', function () {
    $images = array_map(fn (int $i) => UploadedFile::fake()->image("{$i}.jpg"), range(1, 13));

    $this->actingAs(User::factory()->create())
        ->post(route('auctions.store'), auctionInput(['images' => $images]))
        ->assertSessionHasErrors('images');
});

test('store rejects non-image files and images over 5 MB', function (UploadedFile $file) {
    $this->actingAs(User::factory()->create())
        ->post(route('auctions.store'), auctionInput(['images' => [$file]]))
        ->assertSessionHasErrors('images.0');
})->with([
    'pdf' => fn () => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
    'gif' => fn () => UploadedFile::fake()->image('anim.gif'),
    'too big' => fn () => UploadedFile::fake()->image('big.jpg')->size(5121),
]);

test('store rejects an end date in the past or more than 30 days away', function (string $endsAt) {
    $this->actingAs(User::factory()->create())
        ->post(route('auctions.store'), auctionInput(['ends_at' => $endsAt]))
        ->assertSessionHasErrors('ends_at');
})->with([
    'past' => fn () => now()->subMinute()->toIso8601String(),
    'too far' => fn () => now()->addDays(31)->toIso8601String(),
]);

// --- edit / update ---

test('seller can open the edit page (prices in cents, Vue shows dollars)', function () {
    $auction = Auction::factory()->create(['starting_price' => 1_250_000]);

    $this->actingAs($auction->seller)
        ->get(route('auctions.edit', $auction->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auctions/Edit')->where('auction.starting_price', 1_250_000));
});

test('other users cannot edit, update or delete', function () {
    $auction = Auction::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('auctions.edit', $auction->id))->assertForbidden();
    $this->actingAs($other)->put(route('auctions.update', $auction->id), auctionInput(['images' => []]))->assertForbidden();
    $this->actingAs($other)->delete(route('auctions.destroy', $auction->id))->assertForbidden();

    expect(Auction::find($auction->id))->not->toBeNull();
});

test('seller can update fields, add and remove images', function () {
    $auction = Auction::factory()->create();
    $old = AuctionImage::factory()->for($auction)->create(['position' => 0, 'path' => 'auctions/old.jpg']);
    $keep = AuctionImage::factory()->for($auction)->create(['position' => 1, 'path' => 'auctions/keep.jpg']);
    Storage::disk('public')->put('auctions/old.jpg', 'x');

    $this->actingAs($auction->seller)
        ->put(route('auctions.update', $auction->id), auctionInput([
            'starting_price' => '9000',
            'images' => [UploadedFile::fake()->image('new.jpg')],
            'remove_images' => [$old->id],
        ]))
        ->assertRedirect(route('auctions.show', $auction->id));

    $auction->refresh();
    expect($auction->starting_price)->toBe(900_000)
        ->and($auction->images->pluck('id')->contains($old->id))->toBeFalse()
        ->and($auction->images->pluck('id')->contains($keep->id))->toBeTrue()
        ->and($auction->images)->toHaveCount(2);
    Storage::disk('public')->assertMissing('auctions/old.jpg');
});

test('update cannot remove every image', function () {
    $auction = Auction::factory()->create();
    $only = AuctionImage::factory()->for($auction)->create();

    $this->actingAs($auction->seller)
        ->put(route('auctions.update', $auction->id), auctionInput(['images' => [], 'remove_images' => [$only->id]]))
        ->assertSessionHasErrors('images');

    expect($auction->images()->count())->toBe(1);
});

test('auction with a bid or already ended cannot be edited or deleted', function (array $state) {
    $auction = Auction::factory()->create($state);

    $this->actingAs($auction->seller)->get(route('auctions.edit', $auction->id))->assertSessionHasErrors('auction');
    $this->actingAs($auction->seller)->put(route('auctions.update', $auction->id), auctionInput(['images' => []]))->assertSessionHasErrors('auction');
    $this->actingAs($auction->seller)->delete(route('auctions.destroy', $auction->id))->assertSessionHasErrors('auction');

    expect(Auction::find($auction->id))->not->toBeNull();
})->with([
    'has a bid' => [['current_price' => 1_300_000]],
    'ended' => [['ends_at' => now()->subHour()]],
]);

// --- delete ---

test('seller can delete an auction and its image files', function () {
    $auction = Auction::factory()->create();
    $image = AuctionImage::factory()->for($auction)->create(['path' => 'auctions/a.jpg']);
    Storage::disk('public')->put('auctions/a.jpg', 'x');

    $this->actingAs($auction->seller)
        ->delete(route('auctions.destroy', $auction->id))
        ->assertRedirect(route('auctions.index'));

    expect(Auction::find($auction->id))->toBeNull()
        ->and(AuctionImage::find($image->id))->toBeNull();
    Storage::disk('public')->assertMissing('auctions/a.jpg');
});
