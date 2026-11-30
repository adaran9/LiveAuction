export type AuctionImage = {
    id: number;
    path: string;
    position: number;
    url: string;
    /** Author and license when the photo requires attribution. */
    credit?: string | null;
    credit_url?: string | null;
};

/** Prices are integer cents; format with formatCents(). */
export type Auction = {
    id: number;
    seller_id: number | null;
    title: string;
    description: string;
    starting_price: number;
    min_increment: number;
    current_price: number | null;
    /** Only present for the seller. */
    reserve_price?: number | null;
    buy_now_price: number | null;
    ends_at: string;
    closed_at: string | null;
    make: string;
    model: string;
    variant: string | null;
    first_registration: string;
    mileage_km: number;
    fuel: string;
    transmission: string;
    power_kw: number;
    engine_cc: number | null;
    body_type: string;
    color: string;
    doors: number;
    seats: number;
    vin?: string | null;
    location: string;
    country: string | null;
    damaged: boolean;
    images: AuctionImage[];
    damages?: Damage[];
    equipment?: string[];
    hidden_reason?: string | null;
    seller?: { id: number; name: string } | null;
};

export type Option = { value: string; label: string };

export type CarOptions = {
    fuel: Option[];
    transmission: Option[];
    body_type: Option[];
    damage_zone: Option[];
    damage_type: Option[];
    damage_severity: Option[];
    equipment: (Option & { group: string })[];
};

export type Damage = {
    id?: number;
    zone: string;
    type: string;
    severity: 'minor' | 'major';
    note: string | null;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

/** A catalogue row: the cover photo instead of every photo. */
export type AuctionListItem = Omit<Auction, 'images'> & {
    cover: AuctionImage | null;
    bids_count: number;
    seller_verified?: boolean;
};

/** Catalogue filters as they appear in the query string (price in dollars). */
export type AuctionFilters = {
    q?: string;
    make?: string;
    model?: string;
    fuel?: string[];
    transmission?: string[];
    body_type?: string[];
    country?: string[];
    equipment?: string[];
    focus?: string[];
    damage?: string;
    year_from?: number | string;
    year_to?: number | string;
    mileage_max?: number | string;
    price_min?: number | string;
    price_max?: number | string;
    power_min?: number | string;
    power_max?: number | string;
    seats_min?: number | string;
    sort?: string;
};

export type AuctionFacets = {
    makes: string[];
    models: string[];
    counts: Record<
        'fuel' | 'transmission' | 'body_type' | 'country' | 'focus',
        Record<string, number>
    >;
};

/** One bid as the public sees it: no identity, only the stable "Bidder N" label. */
export type PublicBid = {
    amount: number;
    bidder_no: number;
    created_at: string | null;
};

/** Payload of the BidPlaced broadcast (cents). */
export type BidPlacedEvent = PublicBid & {
    min_next_bid: number;
    bid_count: number;
    ends_at: string;
    reserve_met: boolean | null;
    /** New visible bids, oldest first (a proxy bid can add two). */
    rows: PublicBid[];
};

export type HomeStats = {
    live: number;
    bidsToday: number;
    nextEndsAt: string | null;
};

export type SoldItem = {
    id: number;
    title: string;
    price: number;
    cover: string | null;
    closed_at: string;
};
