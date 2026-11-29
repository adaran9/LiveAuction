<?php

namespace App\Interfaces;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

/**
 * Cars a user marked to watch.
 */
interface WatchlistServiceInterface
{
    /**
     * Watch or stop watching. Returns true when the car is now watched.
     *
     * @throws ModelNotFoundException when the auction does not exist
     * @throws ValidationException on `watch` for the seller's own car
     */
    public function toggle(int $auctionId, int $userId): bool;

    public function isWatching(int $auctionId, ?int $userId): bool;

    /**
     * @return list<array{id: int, title: string, cover: string|null, price: int, current_price: int|null, ends_at: string, ended: bool}>
     */
    public function list(int $userId): array;
}
