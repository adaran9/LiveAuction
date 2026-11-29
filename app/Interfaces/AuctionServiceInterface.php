<?php

namespace App\Interfaces;

use App\Models\Auction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Auction listings: create, read, update and delete. All money is integer cents.
 */
interface AuctionServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, Auction>
     */
    public function list(int $perPage = 24): LengthAwarePaginator;

    public function find(int $id): Auction;

    /**
     * The seller's own auction, only while it can still be changed.
     *
     * @throws AuthorizationException when the user is not the seller
     * @throws ValidationException when it has a bid or has ended
     */
    public function findForSeller(int $id, int $sellerId): Auction;

    public function canEdit(Auction $auction, ?int $userId): bool;

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $images
     */
    public function create(int $sellerId, array $data, array $images): Auction;

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $newImages
     * @param  list<int>  $removeImageIds
     */
    public function update(int $id, int $sellerId, array $data, array $newImages, array $removeImageIds): Auction;

    public function delete(int $id, int $sellerId): void;
}
