<?php

namespace Database\Factories;

use App\Enums\BodyType;
use App\Enums\Fuel;
use App\Enums\Transmission;
use App\Models\Auction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Auction>
 */
class AuctionFactory extends Factory
{
    /**
     * @var list<array{0: string, 1: string, 2: string, 3: BodyType}>
     */
    private const CARS = [
        ['Audi', 'A4 Avant', '35 TDI Business', BodyType::Estate],
        ['BMW', 'X3', '30d M Sport', BodyType::Suv],
        ['Volkswagen', 'Golf', '1.5 TSI Life', BodyType::Hatchback],
        ['Mercedes-Benz', 'C-Class', 'C 220 d AMG Line', BodyType::Sedan],
        ['Skoda', 'Octavia Combi', '2.0 TDI Style', BodyType::Estate],
        ['Toyota', 'RAV4', '2.5 Hybrid', BodyType::Suv],
        ['Tesla', 'Model 3', 'Long Range', BodyType::Sedan],
        ['Ford', 'Transit Custom', '2.0 EcoBlue', BodyType::Van],
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$make, $model, $variant, $bodyType] = fake()->randomElement(self::CARS);
        $fuel = $make === 'Tesla' ? Fuel::Electric : fake()->randomElement([Fuel::Petrol, Fuel::Diesel, Fuel::Hybrid]);

        return [
            'seller_id' => User::factory(),
            'title' => "{$make} {$model} {$variant}",
            'description' => fake()->paragraph(),
            'starting_price' => fake()->numberBetween(20, 400) * 100 * 100,
            'min_increment' => 100 * 100,
            'ends_at' => now()->addDays(fake()->numberBetween(1, 7)),
            'make' => $make,
            'model' => $model,
            'variant' => $variant,
            'first_registration' => fake()->dateTimeBetween('-10 years', '-6 months'),
            'mileage_km' => fake()->numberBetween(5_000, 250_000),
            'fuel' => $fuel,
            'transmission' => fake()->randomElement(Transmission::cases()),
            'power_kw' => fake()->numberBetween(60, 250),
            'engine_cc' => $fuel === Fuel::Electric ? null : fake()->randomElement([1_498, 1_968, 2_487, 2_993]),
            'body_type' => $bodyType,
            'color' => fake()->randomElement(['Black', 'White', 'Grey', 'Silver', 'Blue', 'Red']),
            'doors' => $bodyType === BodyType::Coupe ? 2 : 5,
            'seats' => 5,
            'vin' => strtoupper(fake()->bothify('WVW?????????######')),
            'location' => fake()->city(),
            'country' => 'RO',
            'equipment' => [],
            'damaged' => fake()->boolean(10),
        ];
    }

    public function open(): static
    {
        return $this->state(fn () => [
            'ends_at' => now()->addDays(fake()->numberBetween(1, 7)),
            'closed_at' => null,
        ]);
    }

    public function ended(): static
    {
        return $this->state(fn () => [
            'ends_at' => now()->subHours(fake()->numberBetween(1, 48)),
        ]);
    }
}
