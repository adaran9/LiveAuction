// Mirror of App\Services\FeeService for the live estimate. PHP stays the authority:
// tests/fixtures/fee-vectors.json is checked by both test suites.
export type FeeConfig = {
    commission_bp: number;
    commission_min: number;
    commission_max: number;
    auction_fee: number;
    vat_bp: number;
    transport: { same: number; neighbour: number; eu: number; outside: number };
    eu: string[];
    neighbours: Record<string, string[]>;
};

export type Breakdown = {
    price: number;
    commission: number;
    auction_fee: number;
    vat: number;
    transport: number;
    total: number;
};

const percent = (cents: number, bp: number) =>
    Math.floor((cents * bp + 5_000) / 10_000);

function zone(config: FeeConfig, from: string | null, to: string) {
    if (from === null) {
        return 'eu';
    }

    if (from === to) {
        return 'same';
    }

    if (
        config.neighbours[from]?.includes(to) ||
        config.neighbours[to]?.includes(from)
    ) {
        return 'neighbour';
    }

    return config.eu.includes(from) && config.eu.includes(to)
        ? 'eu'
        : 'outside';
}

export function breakdown(
    config: FeeConfig,
    price: number,
    from: string | null,
    to: string,
): Breakdown {
    const commission = Math.min(
        config.commission_max,
        Math.max(config.commission_min, percent(price, config.commission_bp)),
    );
    const vat = config.eu.includes(to)
        ? percent(commission + config.auction_fee, config.vat_bp)
        : 0;
    const transport = config.transport[zone(config, from, to)];

    return {
        price,
        commission,
        auction_fee: config.auction_fee,
        vat,
        transport,
        total: price + commission + config.auction_fee + vat + transport,
    };
}
