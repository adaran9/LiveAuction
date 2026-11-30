<?php

use App\Interfaces\FeeServiceInterface;

$vectors = json_decode((string) file_get_contents(__DIR__.'/../../fixtures/fee-vectors.json'), true)['cases'];

test('breakdown matches the shared vectors', function (array $case) {
    expect(app(FeeServiceInterface::class)->breakdown($case['price'], $case['from'], $case['to']))->toBe([
        'price' => $case['price'],
        'commission' => $case['commission'],
        'auction_fee' => $case['auction_fee'],
        'vat' => $case['vat'],
        'transport' => $case['transport'],
        'total' => $case['total'],
    ]);
})->with(array_combine(array_column($vectors, 'name'), array_map(fn ($c) => [$c], $vectors)));

test('the frontend gets the same rates and the country list', function () {
    $public = app(FeeServiceInterface::class)->forFrontend();

    expect($public['fees'])->toBe(config('liveauction.fees'))
        ->and($public['countries'])->toHaveKey('RO', 'Romania');
});
