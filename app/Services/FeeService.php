<?php

namespace App\Services;

use App\Interfaces\FeeServiceInterface;

class FeeService implements FeeServiceInterface
{
    public function breakdown(int $price, ?string $from, string $to): array
    {
        /** @var array{commission_bp: int, commission_min: int, commission_max: int, auction_fee: int, vat_bp: int, transport: array<string, int>, eu: list<string>} $fees */
        $fees = config('liveauction.fees');

        $commission = $this->commission($price);
        $vat = in_array($to, $fees['eu'], true) ? $this->percent($commission + $fees['auction_fee'], $fees['vat_bp']) : 0;
        $transport = $fees['transport'][$this->zone($from, $to)];

        return [
            'price' => $price,
            'commission' => $commission,
            'auction_fee' => $fees['auction_fee'],
            'vat' => $vat,
            'transport' => $transport,
            'total' => $price + $commission + $fees['auction_fee'] + $vat + $transport,
        ];
    }

    public function commission(int $price): int
    {
        /** @var array{commission_bp: int, commission_min: int, commission_max: int} $fees */
        $fees = config('liveauction.fees');

        return min($fees['commission_max'], max($fees['commission_min'], $this->percent($price, $fees['commission_bp'])));
    }

    public function forFrontend(): array
    {
        /** @var array<string, mixed> $fees */
        $fees = config('liveauction.fees');
        /** @var array<string, string> $countries */
        $countries = config('liveauction.countries');

        return ['fees' => $fees, 'countries' => $countries];
    }

    public function countryCodes(): array
    {
        /** @var array<string, string> $countries */
        $countries = config('liveauction.countries');

        return array_keys($countries);
    }

    /** Rounded half up, integers only (the browser mirror does the same). */
    private function percent(int $cents, int $basisPoints): int
    {
        return intdiv($cents * $basisPoints + 5_000, 10_000);
    }

    private function zone(?string $from, string $to): string
    {
        /** @var array{eu: list<string>, neighbours: array<string, list<string>>} $fees */
        $fees = config('liveauction.fees');

        return match (true) {
            $from === null => 'eu',
            $from === $to => 'same',
            in_array($to, $fees['neighbours'][$from] ?? [], true) || in_array($from, $fees['neighbours'][$to] ?? [], true) => 'neighbour',
            in_array($from, $fees['eu'], true) && in_array($to, $fees['eu'], true) => 'eu',
            default => 'outside',
        };
    }
}
