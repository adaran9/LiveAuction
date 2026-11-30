<?php

namespace App\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Public archive of ended auctions: what cars really sold for. */
interface ResultsServiceInterface
{
    /**
     * Ended auctions, newest first: sold price, or the highest bid when not sold. No identities.
     *
     * @param  array{make?: string|null, model?: string|null}  $filters
     * @return LengthAwarePaginator<int, array{id: int, title: string, make: string, model: string, year: int, mileage_km: int, cover: string|null, closed_at: string|null, sold: bool, price: int|null}>
     */
    public function search(array $filters, int $perPage = 24): LengthAwarePaginator;

    /**
     * Market reference per model: how many sold and the median sold price (cents), most sold first.
     *
     * @param  array{make?: string|null, model?: string|null}  $filters
     * @return list<array{make: string, model: string, sold: int, median: int}>
     */
    public function models(array $filters): array;

    /** @return list<string> makes that have ended auctions */
    public function makes(): array;
}
