<?php

/*
 * Buyer costs on top of the hammer price, in cents and basis points (1 bp = 0.01%).
 * Read only through FeeServiceInterface; the same values go to Vue for the live estimate.
 */
$eu = ['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE'];

return [
    'fees' => [
        'commission_bp' => 500,
        'commission_min' => 25_000,
        'commission_max' => 500_000,
        'auction_fee' => 9_900,
        // VAT on commission + auction fee, only when the car is delivered inside the EU.
        'vat_bp' => 2_100,
        'transport' => ['same' => 30_000, 'neighbour' => 60_000, 'eu' => 90_000, 'outside' => 180_000],
        'eu' => $eu,
        // Land borders between the countries we deliver to (checked both ways).
        'neighbours' => [
            'AT' => ['DE', 'CZ', 'SK', 'HU', 'SI', 'IT', 'CH'], 'BE' => ['FR', 'LU', 'DE', 'NL'], 'BG' => ['RO', 'RS', 'GR', 'TR'],
            'HR' => ['SI', 'HU', 'RS'], 'CZ' => ['DE', 'PL', 'SK', 'AT'], 'DK' => ['DE'], 'EE' => ['LV'], 'FI' => ['SE', 'NO'],
            'FR' => ['BE', 'LU', 'DE', 'CH', 'IT', 'ES'], 'DE' => ['DK', 'PL', 'CZ', 'AT', 'CH', 'FR', 'LU', 'BE', 'NL'],
            'GR' => ['BG', 'TR'], 'HU' => ['AT', 'SK', 'UA', 'RO', 'RS', 'HR', 'SI'], 'IE' => ['GB'], 'IT' => ['FR', 'CH', 'AT', 'SI'],
            'LV' => ['EE', 'LT'], 'LT' => ['LV', 'PL'], 'LU' => ['BE', 'DE', 'FR'], 'NL' => ['DE', 'BE'], 'PL' => ['DE', 'CZ', 'SK', 'UA', 'LT'],
            'PT' => ['ES'], 'RO' => ['HU', 'UA', 'MD', 'BG', 'RS'], 'SK' => ['CZ', 'PL', 'UA', 'HU', 'AT'], 'SI' => ['IT', 'AT', 'HU', 'HR'],
            'ES' => ['FR', 'PT'], 'SE' => ['NO', 'FI'], 'CH' => ['DE', 'FR', 'IT', 'AT'], 'NO' => ['SE', 'FI'], 'GB' => ['IE'],
            'RS' => ['HU', 'RO', 'BG', 'HR'], 'MD' => ['RO', 'UA'], 'UA' => ['PL', 'SK', 'HU', 'RO', 'MD'], 'TR' => ['GR', 'BG'],
        ],
    ],

    // Countries a car can be listed in or delivered to (ISO 3166-1 alpha-2 => English name).
    'countries' => [
        'AT' => 'Austria', 'BE' => 'Belgium', 'BG' => 'Bulgaria', 'HR' => 'Croatia', 'CY' => 'Cyprus', 'CZ' => 'Czech Republic',
        'DK' => 'Denmark', 'EE' => 'Estonia', 'FI' => 'Finland', 'FR' => 'France', 'DE' => 'Germany', 'GR' => 'Greece',
        'HU' => 'Hungary', 'IE' => 'Ireland', 'IT' => 'Italy', 'LV' => 'Latvia', 'LT' => 'Lithuania', 'LU' => 'Luxembourg',
        'MT' => 'Malta', 'MD' => 'Moldova', 'NL' => 'Netherlands', 'NO' => 'Norway', 'PL' => 'Poland', 'PT' => 'Portugal',
        'RO' => 'Romania', 'RS' => 'Serbia', 'SK' => 'Slovakia', 'SI' => 'Slovenia', 'ES' => 'Spain', 'SE' => 'Sweden',
        'CH' => 'Switzerland', 'TR' => 'Turkey', 'UA' => 'Ukraine', 'GB' => 'United Kingdom', 'US' => 'United States',
    ],
];
