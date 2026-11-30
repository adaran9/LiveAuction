import { describe, expect, it } from 'vitest';
import vectors from '../../../tests/fixtures/fee-vectors.json';
import { breakdown, type FeeConfig } from './fees';

// The rates as PHP sends them (config/liveauction.php); only the parts the cases use.
const config: FeeConfig = {
    commission_bp: 500,
    commission_min: 25_000,
    commission_max: 500_000,
    auction_fee: 9_900,
    vat_bp: 2_100,
    transport: {
        same: 30_000,
        neighbour: 60_000,
        eu: 90_000,
        outside: 180_000,
    },
    eu: [
        'AT',
        'BE',
        'BG',
        'HR',
        'CY',
        'CZ',
        'DK',
        'EE',
        'FI',
        'FR',
        'DE',
        'GR',
        'HU',
        'IE',
        'IT',
        'LV',
        'LT',
        'LU',
        'MT',
        'NL',
        'PL',
        'PT',
        'RO',
        'SK',
        'SI',
        'ES',
        'SE',
    ],
    neighbours: {
        RO: ['HU', 'UA', 'MD', 'BG', 'RS'],
        CH: ['DE', 'FR', 'IT', 'AT'],
        DE: ['CH'],
    },
};

describe('breakdown (mirror of FeeService)', () => {
    it.each(vectors.cases)('$name', (c) => {
        expect(breakdown(config, c.price, c.from, c.to)).toEqual({
            price: c.price,
            commission: c.commission,
            auction_fee: c.auction_fee,
            vat: c.vat,
            transport: c.transport,
            total: c.total,
        });
    });
});
