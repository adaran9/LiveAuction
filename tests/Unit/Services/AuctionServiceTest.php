<?php

use App\Interfaces\AuctionServiceInterface;
use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\User;
use App\Services\AuctionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('public');
    $this->service = app(AuctionServiceInterface::class);
});

/**
 * @return array<string, mixed>
 */
function serviceData(array $overrides = []): array
{
    $data = Auction::factory()->make()->only([
        'title', 'description', 'starting_price', 'min_increment', 'ends_at', 'make', 'model', 'variant',
        'first_registration', 'mileage_km', 'fuel', 'transmission', 'power_kw', 'engine_cc', 'body_type',
        'color', 'doors', 'seats', 'vin', 'location', 'damaged',
    ]);

    return array_merge($data, $overrides);
}

test('the interface resolves to the service', function () {
    expect($this->service)->toBeInstanceOf(AuctionService::class);
});

test('create stores cents as given, generates a title and stores images in order', function () {
    $seller = User::factory()->create();

    $auction = $this->service->create($seller->id, serviceData(['title' => null, 'make' => 'BMW', 'model' => 'X3', 'variant' => null, 'starting_price' => 1_250_000]), [
        UploadedFile::fake()->image('a.jpg'),
        UploadedFile::fake()->image('b.jpg'),
    ]);

    expect($auction->starting_price)->toBe(1_250_000)
        ->and($auction->title)->toBe('BMW X3')
        ->and($auction->images->pluck('position')->all())->toBe([0, 1]);
    expect(Storage::disk('public')->allFiles("auctions/{$auction->id}"))->toHaveCount(2);
});

test('create removes stored files when saving fails', function () {
    $seller = User::factory()->create();

    expect(fn () => $this->service->create($seller->id, serviceData(['make' => null]), [UploadedFile::fake()->image('a.jpg')]))
        ->toThrow(Exception::class);

    expect(Storage::disk('public')->allFiles())->toBeEmpty()
        ->and(Auction::count())->toBe(0);
});

test('findForSeller rejects other users and locked auctions', function () {
    $auction = Auction::factory()->create();

    expect(fn () => $this->service->findForSeller($auction->id, User::factory()->create()->id))
        ->toThrow(AuthorizationException::class);

    $auction->forceFill(['current_price' => 1])->save();
    expect(fn () => $this->service->findForSeller($auction->id, $auction->seller_id))
        ->toThrow(ValidationException::class);
});

test('update appends new images after the last position', function () {
    $auction = Auction::factory()->create();
    AuctionImage::factory()->for($auction)->create(['position' => 4]);

    $updated = $this->service->update($auction->id, $auction->seller_id, serviceData(), [UploadedFile::fake()->image('n.jpg')], []);

    expect($updated->images->pluck('position')->all())->toBe([4, 5]);
});

test('update rejects more than 12 images in total', function () {
    $auction = Auction::factory()->has(AuctionImage::factory()->count(12), 'images')->create();

    expect(fn () => $this->service->update($auction->id, $auction->seller_id, serviceData(), [UploadedFile::fake()->image('n.jpg')], []))
        ->toThrow(ValidationException::class);
});

test('update ignores image ids of another auction', function () {
    $auction = Auction::factory()->has(AuctionImage::factory(), 'images')->create();
    $foreign = AuctionImage::factory()->create();

    $this->service->update($auction->id, $auction->seller_id, serviceData(), [], [$foreign->id]);

    expect(AuctionImage::find($foreign->id))->not->toBeNull();
});

test('search takes the price filter in cents', function () {
    Auction::factory()->open()->create(['starting_price' => 1_000_000, 'title' => 'Cheap']);
    Auction::factory()->open()->create(['starting_price' => 2_000_000, 'title' => 'Dear']);

    expect($this->service->search(['price_max' => 1_500_000])->pluck('title')->all())->toBe(['Cheap']);
});

test('facets return no models until a make is chosen', function () {
    Auction::factory()->open()->create(['make' => 'BMW', 'model' => 'X3']);

    $facets = $this->service->facets([]);

    expect($facets['makes'])->toBe(['BMW'])->and($facets['models'])->toBe([])
        ->and($this->service->facets(['make' => 'BMW'])['models'])->toBe(['X3']);
});

test('viewer state for guest, seller and winner', function () {
    $winner = User::factory()->create();
    $open = Auction::factory()->open()->create();
    $ended = Auction::factory()->ended()->create(['current_price' => 100]);
    $ended->forceFill(['winner_id' => $winner->id])->save();

    expect($this->service->viewer($open, null))->toMatchArray(['canEdit' => false, 'isSeller' => false, 'isWinner' => false, 'ended' => false])
        ->and($this->service->viewer($open, $open->seller_id))->toMatchArray(['canEdit' => true, 'isSeller' => true, 'isWinner' => false, 'ended' => false])
        ->and($this->service->viewer($ended, $winner->id))->toMatchArray(['canEdit' => false, 'isSeller' => false, 'isWinner' => true, 'ended' => true]);
});

test('close returns true the first time and false afterwards', function () {
    $auction = Auction::factory()->ended()->create();

    expect($this->service->close($auction->id))->toBeTrue()
        ->and($this->service->close($auction->id))->toBeFalse();
});

test('close does nothing on an auction that has not ended', function () {
    $auction = Auction::factory()->open()->create();

    expect($this->service->close($auction->id))->toBeFalse()
        ->and($auction->fresh()->closed_at)->toBeNull();
});
