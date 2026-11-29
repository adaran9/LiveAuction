<?php

namespace App\Interfaces;

/**
 * A user's own bids and listings. Money in cents; rows carry no other users' identities.
 */
interface UserActivityServiceInterface
{
    /**
     * @return array{active: list<array<string, mixed>>, won: list<array<string, mixed>>, lost: list<array<string, mixed>>}
     */
    public function myBids(int $userId): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function myListings(int $sellerId): array;
}
