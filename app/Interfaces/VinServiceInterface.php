<?php

namespace App\Interfaces;

interface VinServiceInterface
{
    /**
     * Local decoding, no network. The model-year character repeats every 30 years, so the
     * first registration picks the cycle. A wrong check digit is a warning (optional outside North America).
     *
     * @return array{valid: bool, wmi: string|null, maker: string|null, region: string|null, year: int|null, checkDigit: bool|null}
     */
    public function decode(string $vin, ?int $registrationYear): array;

    /** The check digit (9th character) for a 17-character VIN; the 9th position is ignored. */
    public function checkDigit(string $vin): string;

    /**
     * Full details from the NHTSA vPIC API (best for US-market cars). Cached per VIN; null when unavailable.
     *
     * @return array{make: string|null, model: string|null, model_year: string|null, body: string|null, engine_l: string|null, fuel: string|null, plant_country: string|null}|null
     */
    public function lookup(string $vin): ?array;
}
