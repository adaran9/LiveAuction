<?php

namespace App\Interfaces;

interface FeeServiceInterface
{
    /**
     * What the buyer pays on top of the hammer price, all in cents. VAT (on commission and
     * auction fee) only when delivered inside the EU; transport from the zone between the countries.
     *
     * @param  string|null  $from  ISO-2 country of the car (unknown counts as "rest of EU")
     * @param  string  $to  ISO-2 delivery country
     * @return array{price: int, commission: int, auction_fee: int, vat: int, transport: int, total: int}
     */
    public function breakdown(int $price, ?string $from, string $to): array;

    /** Buyer commission on a price (cents), with its minimum and maximum. */
    public function commission(int $price): int;

    /**
     * Rates and countries for the live estimate in the browser.
     *
     * @return array{fees: array<string, mixed>, countries: array<string, string>}
     */
    public function forFrontend(): array;

    /**
     * @return list<string> ISO-2 codes a car can be listed in or delivered to
     */
    public function countryCodes(): array;
}
