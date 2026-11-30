import type { FeeConfig } from '@/lib/fees';

/** What the server sends for the live price estimate (FeeService::forFrontend). */
export type Pricing = {
    fees: FeeConfig;
    countries: Record<string, string>;
};
