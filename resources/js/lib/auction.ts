import { getActiveLanguage } from 'laravel-vue-i18n';
import type { Auction, AuctionListItem, Option } from '@/types';

/** Dates follow the chosen language; money stays in US dollars ($12,500). */
const dateLocale = () => (getActiveLanguage() === 'ro' ? 'ro-RO' : 'en-US');

const usd = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    maximumFractionDigits: 0,
});

/** Integer cents to whole dollars: 1250000 -> "$12,500". */
export function formatCents(cents: number): string {
    return usd.format(Math.round(cents / 100));
}

const usdCents = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    minimumFractionDigits: 2,
});

/** Exact amount for fee lines: cents shown only when there are any ($1,712.50, $99). */
export function formatExact(cents: number): string {
    return cents % 100 === 0
        ? formatCents(cents)
        : usdCents.format(cents / 100);
}

export function formatDateTime(iso: string): string {
    return new Intl.DateTimeFormat(dateLocale(), {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(iso));
}

export function formatKm(km: number): string {
    return `${new Intl.NumberFormat(dateLocale()).format(km)} km`;
}

/** The price shown to buyers: the leading bid, or the starting price before any bid. */
export function displayPrice(auction: Auction | AuctionListItem): number {
    return auction.current_price ?? auction.starting_price;
}

export function labelOf(options: Option[], value: string): string {
    return options.find((option) => option.value === value)?.label ?? value;
}

export function horsepower(kw: number): number {
    return Math.round(kw * 1.341);
}

/** ISO (UTC) -> value for <input type="datetime-local"> in the viewer's time zone. */
export function toLocalInput(iso: string): string {
    const date = new Date(iso);
    const offset = date.getTimezoneOffset() * 60_000;

    return new Date(date.getTime() - offset).toISOString().slice(0, 16);
}

/** <input type="datetime-local"> value -> ISO with the viewer's offset, so the server stores UTC. */
export function fromLocalInput(value: string): string {
    return value ? new Date(value).toISOString() : value;
}
