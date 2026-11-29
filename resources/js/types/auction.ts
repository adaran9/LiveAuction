export type AuctionImage = {
    id: number;
    path: string;
    position: number;
    url: string;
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
    damaged: boolean;
    images: AuctionImage[];
    seller?: { id: number; name: string } | null;
};

export type Option = { value: string; label: string };

export type CarOptions = {
    fuel: Option[];
    transmission: Option[];
    body_type: Option[];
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
};

/** Catalogue filters as they appear in the query string (price in dollars). */
export type AuctionFilters = {
    make?: string;
    model?: string;
    fuel?: string;
    transmission?: string;
    body_type?: string;
    year_from?: number | string;
    year_to?: number | string;
    mileage_max?: number | string;
    price_max?: number | string;
    sort?: string;
};

export type AuctionFacets = { makes: string[]; models: string[] };
