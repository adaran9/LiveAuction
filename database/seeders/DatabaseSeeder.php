<?php

namespace Database\Seeders;

use App\Interfaces\AuctionServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use App\Interfaces\VinServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\MaxBid;
use App\Models\Payment;
use App\Models\User;
use App\Models\WatchlistItem;
use Database\Seeders\Demo\CommonsPhotos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Demo data: real models with exact Wikimedia Commons photos and every auction state.
 * Run with `php artisan migrate:fresh --seed`. All accounts use the password "password".
 */
class DatabaseSeeder extends Seeder
{
    /** Real world manufacturer identifiers, so demo VINs decode to the right maker. */
    private const WMI = [
        'Audi' => 'WAU', 'BMW' => 'WBA', 'Dacia' => 'UU1', 'Ford' => 'WF0', 'Hyundai' => 'TMA', 'Kia' => 'U5Y', 'Mazda' => 'JMZ',
        'Mercedes-Benz' => 'W1K', 'Peugeot' => 'VF3', 'Porsche' => 'WP0', 'Renault' => 'VF1', 'Skoda' => 'TMB', 'Tesla' => 'LRW',
        'Toyota' => 'SB1', 'Volkswagen' => 'WVW', 'Volvo' => 'YV1',
    ];

    /** Equipment every demo car has, plus one of the EXTRAS sets (also named in the description). */
    private const BASE_EQUIPMENT = ['air_conditioning', 'climate_control', 'cruise_control', 'bluetooth', 'alloy_wheels', 'isofix'];

    public const EXTRAS = [
        ['text' => 'LED headlights, adaptive cruise control, heated seats, rear camera', 'equipment' => ['led_headlights', 'adaptive_cruise', 'heated_seats', 'rear_camera']],
        ['text' => 'navigation, parking sensors front and rear, keyless entry, Apple CarPlay', 'equipment' => ['navigation', 'parking_sensors', 'keyless_entry', 'apple_carplay']],
        ['text' => 'panoramic roof, leather interior, blind spot assist, wireless charging', 'equipment' => ['panoramic_roof', 'leather', 'blind_spot', 'wireless_charging']],
    ];

    /** @var list<string> set by description() for the listing being built */
    private array $equipment = [];

    /** Country names used in Demo/cars.php locations => ISO-2. */
    private const COUNTRY = [
        'Austria' => 'AT', 'Czech Republic' => 'CZ', 'France' => 'FR', 'Germany' => 'DE', 'Italy' => 'IT', 'Netherlands' => 'NL',
        'Romania' => 'RO', 'Spain' => 'ES', 'Sweden' => 'SE', 'Switzerland' => 'CH',
    ];

    public function run(AuctionServiceInterface $auctions, PaymentServiceInterface $payments): void
    {
        $seller = User::factory()->create(['name' => 'Sam Seller', 'email' => 'seller@example.com']);
        $dealer = User::factory()->create(['name' => 'Dana Dealer', 'email' => 'dealer@example.com']);
        $buyer = User::factory()->create(['name' => 'Bea Buyer', 'email' => 'buyer@example.com']);
        $third = User::factory()->create(['name' => 'Cal Third', 'email' => 'third@example.com']);
        User::factory()->create(['name' => 'Ada Admin', 'email' => 'admin@example.com', 'is_admin' => true]);

        $sellers = [$seller, $dealer];
        $bidders = [$buyer, $third, $dealer];

        foreach (require __DIR__.'/Demo/cars.php' as $i => $car) {
            $owner = $sellers[$i % 2];
            $auction = $this->listing($car, $owner);
            $this->photos($auction, $car);

            // A few honest condition reports.
            match ($i % 5) {
                1 => $auction->damages()->create(['zone' => 'front_bumper', 'type' => 'scratch', 'severity' => 'minor', 'note' => 'Small parking scuff, 4 cm']),
                3 => $auction->damages()->createMany([
                    ['zone' => 'rear_left_door', 'type' => 'dent', 'severity' => 'minor', 'note' => 'Door ding, paint intact'],
                    ['zone' => 'wheels', 'type' => 'scratch', 'severity' => 'minor', 'note' => 'Kerbed front right rim'],
                ]),
                default => null,
            };
            $this->bids($auction, $car, array_values(array_filter($bidders, fn (User $u) => $u->id !== $owner->id)));

            if (in_array($car['scenario'], ['sold', 'paid', 'unsold', 'nobids'], true)) {
                $auctions->close($auction->id);
            }

            if ($car['scenario'] === 'paid') {
                $payment = Payment::query()->where('auction_id', $auction->id)->first();
                if ($payment !== null && $payment->user_id !== null) {
                    $payments->pay($payment->id, $payment->user_id, '4242424242424242', 'RO');
                }
            }
        }

        // Bea follows a few cars, including the ones ending soon.
        Auction::query()->whereIn('make', ['Tesla', 'Porsche', 'Mazda', 'Volkswagen'])->pluck('id')
            ->each(fn (int $id) => WatchlistItem::query()->create(['user_id' => $buyer->id, 'auction_id' => $id]));
    }

    /**
     * @param  array<string, mixed>  $car
     */
    private function listing(array $car, User $seller): Auction
    {
        $endsAt = match ($car['scenario']) {
            'soon' => now()->addMinutes(3),
            'soon2' => now()->addMinutes(9),
            'hour' => now()->addMinutes(50),
            'sold' => now()->subHours(2),
            'paid' => now()->subDay(),
            'unsold' => now()->subHours(3),
            'nobids' => now()->subHours(5),
            default => now()->addHours(fake()->numberBetween(20, 140)),
        };

        return Auction::query()->create([
            'seller_id' => $seller->id,
            'title' => "{$car['make']} {$car['model']} {$car['variant']}",
            'description' => $this->description($car),
            'equipment' => $this->equipment,
            'starting_price' => $car['start'] * 100,
            'min_increment' => $this->increment($car['start']) * 100,
            'reserve_price' => $car['reserve'] === null ? null : $car['reserve'] * 100,
            'buy_now_price' => $car['buy_now'] === null ? null : $car['buy_now'] * 100,
            'ends_at' => $endsAt,
            'make' => $car['make'],
            'model' => $car['model'],
            'variant' => $car['variant'],
            'first_registration' => sprintf('%d-%02d-15', $car['year'], fake()->numberBetween(1, 12)),
            'mileage_km' => $car['km'],
            'fuel' => $car['fuel'],
            'transmission' => $car['transmission'],
            'power_kw' => $car['kw'],
            'engine_cc' => $car['cc'],
            'body_type' => $car['body'],
            'color' => $car['color'],
            'doors' => $car['doors'],
            'seats' => $car['seats'],
            'vin' => self::vin($car['make'], $car['year']),
            'location' => $car['location'],
            'country' => self::COUNTRY[trim((string) strrchr($car['location'], ','), ', ')],
            'damaged' => false,
        ]);
    }

    /**
     * Copy the cached Commons photos into this auction, keeping each credit.
     *
     * @param  array<string, mixed>  $car
     */
    private function photos(Auction $auction, array $car): void
    {
        foreach (CommonsPhotos::fetch($car['slug'], $car['photos']) as $position => $photo) {
            $path = "auctions/{$auction->id}/{$photo['file']}";
            Storage::disk('public')->put($path, File::get(storage_path("app/demo-photos/{$car['slug']}/{$photo['file']}")));

            $auction->images()->create([
                'path' => $path,
                'position' => $position,
                'credit' => $photo['credit'],
                'credit_url' => $photo['credit_url'],
            ]);
        }
    }

    /**
     * A believable bid history: alternating bidders rising by the increment over the last day and a half.
     * Sold / paid auctions end at or above the reserve, unsold ones below it; bids stay under buy now.
     *
     * @param  array<string, mixed>  $car
     * @param  list<User>  $bidders
     */
    private function bids(Auction $auction, array $car, array $bidders): void
    {
        $count = match ($car['scenario']) {
            'nobids' => 0,
            'live' => fake()->numberBetween(0, 6),
            default => fake()->numberBetween(4, 8),
        };

        if ($count === 0) {
            return;
        }

        $step = $this->increment($car['start']);
        $reserve = $car['reserve'];

        if (in_array($car['scenario'], ['sold', 'paid'], true) && $reserve !== null) {
            $step = max($step, (int) ceil(($reserve - $car['start']) / ($count - 1) / 100) * 100);
        } elseif ($car['scenario'] === 'unsold' && $reserve !== null) {
            $step = max(100, (int) floor(($reserve - $car['start'] - 100) / $count / 100) * 100);
        }

        $cap = $car['buy_now'] !== null ? $car['buy_now'] - 1 : PHP_INT_MAX;
        $labels = [];
        $at = $auction->ends_at->subHours(36);
        $amount = $car['start'];
        $last = $amount;
        $leaderId = null;

        for ($n = 0; $n < $count && $amount <= $cap; $n++) {
            $bidder = $bidders[$n % count($bidders)];
            $labels[$bidder->id] ??= count($labels) + 1;
            $at = $at->addMinutes(fake()->numberBetween(20, 240));

            Bid::query()->create([
                'auction_id' => $auction->id,
                'user_id' => $bidder->id,
                'bidder_no' => $labels[$bidder->id],
                'amount' => $amount * 100,
            ])->forceFill(['created_at' => $at->min(now()->subMinute())])->save();

            $last = $amount;
            $leaderId = $bidder->id;
            $amount += $step;
        }

        $auction->forceFill(['current_price' => $last * 100, 'leader_id' => $leaderId])->save();

        // Each bidder's highest bid doubles as their maximum (proxy bidding).
        foreach (Bid::query()->where('auction_id', $auction->id)->selectRaw('user_id, max(amount) as top')->groupBy('user_id')->get() as $row) {
            MaxBid::query()->create(['auction_id' => $auction->id, 'user_id' => $row->user_id, 'amount' => (int) $row->getAttribute('top'), 'set_at' => $at]);
        }
    }

    /** A plausible VIN: real WMI, the model-year code, a correct check digit. */
    public static function vin(string $make, int $year): string
    {
        $codes = 'ABCDEFGHJKLMNPRSTVWXY123456789';
        $vin = (self::WMI[$make] ?? 'WVW').'ZZZ'.strtoupper(fake()->bothify('??')).'0'
            .$codes[($year - 1980) % 30].strtoupper(fake()->randomElement(['A', 'B', 'K', 'W', 'S'])).fake()->numerify('######');
        $vin = strtr($vin, ['I' => 'J', 'O' => 'P', 'Q' => 'R']);

        return substr_replace($vin, app(VinServiceInterface::class)->checkDigit($vin), 8, 1);
    }

    private function increment(int $start): int
    {
        return match (true) {
            $start < 20000 => 100,
            $start < 50000 => 250,
            default => 1000,
        };
    }

    /**
     * @param  array<string, mixed>  $car
     */
    private function description(array $car): string
    {
        $km = number_format($car['km']);
        $owner = fake()->randomElement(['One owner', 'Two owners', 'Company car, one driver']);
        $history = fake()->randomElement([
            'full service history at an official dealer',
            'complete service book, last service 3,000 km ago',
            'all services documented, new brakes and tyres this year',
        ]);
        $extras = array_rand(self::EXTRAS);
        $this->equipment = [...self::BASE_EQUIPMENT, ...self::EXTRAS[$extras]['equipment']];
        $extras = self::EXTRAS[$extras]['text'];

        return "{$owner}, {$history}. {$car['variant']}, first registered {$car['year']}, {$km} km.\n\n"
            ."Equipment: {$extras}.\n\n"
            ."Located in {$car['location']}. Viewing by appointment.";
    }
}
