<?php

use App\Interfaces\VinServiceInterface;

test('a North American VIN with a correct check digit decodes', function () {
    $vin = app(VinServiceInterface::class)->decode('1M8GDM9AXKP042788', 2019);

    expect($vin)->toMatchArray(['valid' => true, 'checkDigit' => true, 'region' => 'North America', 'year' => 2019, 'wmi' => '1M8']);
});

test('the maker comes from the first three characters; the year is resolved with the registration', function () {
    $vins = app(VinServiceInterface::class);

    expect($vins->decode('WAUZZZF40MA000001', 2021))->toMatchArray(['maker' => 'Audi', 'region' => 'Europe', 'year' => 2021])
        ->and($vins->decode('WAUZZZF40MA000001', 1991)['year'])->toBe(1991);
});

test('a wrong check digit is only a warning (optional outside North America); bad formats are invalid', function () {
    $vins = app(VinServiceInterface::class);

    expect($vins->decode('WAUZZZF40MA000001', 2021))->toMatchArray(['valid' => true, 'checkDigit' => false])
        ->and($vins->decode('WAUZZZF40MA00000I', 2021)['valid'])->toBeFalse()
        ->and($vins->decode('SHORT', 2021)['valid'])->toBeFalse();
});

test('checkDigit computes the ninth character', function () {
    expect(app(VinServiceInterface::class)->checkDigit('1M8GDM9A_KP042788'))->toBe('X');
});
