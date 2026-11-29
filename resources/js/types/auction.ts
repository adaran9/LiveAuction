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
