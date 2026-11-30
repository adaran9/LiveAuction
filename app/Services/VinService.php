<?php

namespace App\Services;

use App\Interfaces\VinServiceInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class VinService implements VinServiceInterface
{
    /** World manufacturer identifiers (first three characters) for the makes we usually see. */
    private const WMI = [
        'WAU' => 'Audi', 'TRU' => 'Audi', 'WUA' => 'Audi', 'WBA' => 'BMW', 'WBS' => 'BMW', 'WBY' => 'BMW', 'WMW' => 'MINI',
        'WDB' => 'Mercedes-Benz', 'WDD' => 'Mercedes-Benz', 'W1K' => 'Mercedes-Benz', 'W1N' => 'Mercedes-Benz', 'WDC' => 'Mercedes-Benz',
        'WVW' => 'Volkswagen', 'WV1' => 'Volkswagen', 'WV2' => 'Volkswagen', 'WVG' => 'Volkswagen', 'WP0' => 'Porsche', 'WP1' => 'Porsche',
        'WF0' => 'Ford', '1FA' => 'Ford', '1FT' => 'Ford', 'W0L' => 'Opel', 'VF1' => 'Renault', 'VF3' => 'Peugeot', 'VF7' => 'Citroën',
        'UU1' => 'Dacia', 'TMB' => 'Skoda', 'VSS' => 'SEAT', 'YV1' => 'Volvo', 'YV4' => 'Volvo', 'ZFA' => 'Fiat', 'ZAR' => 'Alfa Romeo',
        'SAL' => 'Land Rover', 'SAJ' => 'Jaguar', 'SJN' => 'Nissan', 'JN1' => 'Nissan', 'JHM' => 'Honda', '1HG' => 'Honda',
        'JTD' => 'Toyota', 'JTE' => 'Toyota', 'SB1' => 'Toyota', '2T1' => 'Toyota', 'JMZ' => 'Mazda', 'JM1' => 'Mazda',
        'KMH' => 'Hyundai', 'TMA' => 'Hyundai', 'KNA' => 'Kia', 'U5Y' => 'Kia', '5YJ' => 'Tesla', '7SA' => 'Tesla', 'LRW' => 'Tesla',
        'XP7' => 'Tesla', '1G1' => 'Chevrolet', '1M8' => 'Motor Coach Industries',
    ];

    private const YEAR_CODES = 'ABCDEFGHJKLMNPRSTVWXY123456789';

    private const WEIGHTS = [8, 7, 6, 5, 4, 3, 2, 10, 0, 9, 8, 7, 6, 5, 4, 3, 2];

    public function decode(string $vin, ?int $registrationYear): array
    {
        $vin = strtoupper(trim($vin));

        if (preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $vin) !== 1) {
            return ['valid' => false, 'wmi' => null, 'maker' => null, 'region' => null, 'year' => null, 'checkDigit' => null];
        }

        $wmi = substr($vin, 0, 3);

        return [
            'valid' => true,
            'wmi' => $wmi,
            'maker' => self::WMI[$wmi] ?? null,
            'region' => $this->region($vin[0]),
            'year' => $this->year($vin[9], $registrationYear),
            'checkDigit' => $this->checkDigit($vin) === $vin[8],
        ];
    }

    public function checkDigit(string $vin): string
    {
        $values = ['A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'E' => 5, 'F' => 6, 'G' => 7, 'H' => 8, 'J' => 1, 'K' => 2, 'L' => 3, 'M' => 4,
            'N' => 5, 'P' => 7, 'R' => 9, 'S' => 2, 'T' => 3, 'U' => 4, 'V' => 5, 'W' => 6, 'X' => 7, 'Y' => 8, 'Z' => 9];
        $sum = 0;

        foreach (str_split(strtoupper($vin)) as $i => $char) {
            if ($i === 8 || $i > 16) {
                continue;
            }
            $sum += (ctype_digit($char) ? (int) $char : ($values[$char] ?? 0)) * self::WEIGHTS[$i];
        }

        $rest = $sum % 11;

        return $rest === 10 ? 'X' : (string) $rest;
    }

    public function lookup(string $vin): ?array
    {
        $vin = strtoupper(trim($vin));
        $key = "vin:nhtsa:{$vin}";

        if (($cached = Cache::get($key)) !== null) {
            /** @var array{make: string|null, model: string|null, model_year: string|null, body: string|null, engine_l: string|null, fuel: string|null, plant_country: string|null} $cached */
            return $cached;
        }

        try {
            $response = Http::timeout(5)->acceptJson()
                ->get('https://vpic.nhtsa.dot.gov/api/vehicles/DecodeVinValues/'.rawurlencode($vin), ['format' => 'json']);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful() || ! is_array($row = $response->json('Results.0'))) {
            return null;
        }

        $value = fn (string $field): ?string => isset($row[$field]) && is_string($row[$field]) && $row[$field] !== '' ? $row[$field] : null;
        $details = [
            'make' => $value('Make'),
            'model' => $value('Model'),
            'model_year' => $value('ModelYear'),
            'body' => $value('BodyClass'),
            'engine_l' => $value('DisplacementL'),
            'fuel' => $value('FuelTypePrimary'),
            'plant_country' => $value('PlantCountry'),
        ];

        Cache::put($key, $details, now()->addDay());

        return $details;
    }

    private function region(string $first): string
    {
        return match (true) {
            $first >= 'A' && $first <= 'H' => 'Africa',
            $first >= 'J' && $first <= 'R' => 'Asia',
            $first >= 'S' && $first <= 'Z' => 'Europe',
            $first >= '1' && $first <= '5' => 'North America',
            $first === '6' || $first === '7' => 'Oceania',
            default => 'South America',
        };
    }

    private function year(string $code, ?int $registrationYear): ?int
    {
        $index = strpos(self::YEAR_CODES, $code);
        if ($index === false) {
            return null;
        }

        // Cycles start in 1980 and 2010; pick the one closest to the registration (or the newer one).
        $candidates = [1980 + $index, 2010 + $index];
        $reference = $registrationYear ?? (int) now()->format('Y');
        usort($candidates, fn (int $a, int $b) => abs($a - $reference) <=> abs($b - $reference));

        return $candidates[0];
    }
}
