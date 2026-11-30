<?php

namespace App\Interfaces;

use App\Models\Auction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Auction listings: create, read, update and delete. All money is integer cents.
 */
interface AuctionServiceInterface
{
    /**
     * Open auctions matching the filters, with only the cover photo.
     *
     * @param  array<string, mixed>  $filters  from SearchAuctionsRequest::filters() (prices in cents, power in kW)
     * @return LengthAwarePaginator<int, Auction>
     */
    public function search(array $filters, int $perPage = 24): LengthAwarePaginator;

    /**
     * Filter choices: makes, models of the chosen make, and per-option counts (each group's
     * counts ignore that group's own selection).
     *
     * @param  array<string, mixed>  $filters
     * @return array{makes: list<string>, models: list<string>, counts: array{fuel: array<string, int>, transmission: array<string, int>, body_type: array<string, int>, country: array<string, int>, focus: array<string, int>}}
     */
    public function facets(array $filters): array;

    /**
     * Home page rows of open auctions.
     *
     * @return array{endingSoon: Collection<int, Auction>, newest: Collection<int, Auction>}
     */
    public function featured(int $limit = 6): array;

    public function find(int $id): Auction;

    /**
     * The auction as this viewer may see it: no VIN for guests, the reserve only for the seller.
     */
    public function forViewer(int $id, ?int $userId): Auction;

    /**
     * The seller's own auction, only while it can still be changed.
     *
     * @throws AuthorizationException when the user is not the seller
     * @throws ValidationException when it has a bid or has ended
     */
    public function findForSeller(int $id, int $sellerId): Auction;

    /**
     * What the viewer may see and do on an auction page.
     *
     * @return array{canEdit: bool, isSeller: bool, isWinner: bool, ended: bool}
     */
    public function viewer(Auction $auction, ?int $userId): array;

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

    /**
     * Lower or remove (null) the reserve of a running auction; buyers hear the new met / not met state.
     *
     * @throws AuthorizationException when the user is not the seller
     * @throws ValidationException on `reserve_price` when not lower, below the start, or ended
     */
    public function lowerReserve(int $id, int $sellerId, ?int $reserve): void;

    /**
     * Close one auction if it has ended and is not closed yet: record the winner
     * (highest bid, only if the reserve is met) and broadcast AuctionEnded once.
     * Idempotent; returns true only for the call that closed it.
     */
    public function close(int $id): bool;

    /**
     * Close every ended, unclosed auction. Returns how many were closed.
     */
    public function closeExpired(): int;

    /**
     * Tell watchers, once per auction, that it ends within the given minutes. Returns how many auctions.
     */
    public function remindEndingSoon(int $minutes = 15): int;

    /**
     * Live numbers for the home banner.
     *
     * @return array{live: int, bidsToday: int, nextEndsAt: string|null}
     */
    public function stats(): array;

    /**
     * Latest closed auctions that sold (no identities).
     *
     * @return list<array{id: int, title: string, price: int, cover: string|null, closed_at: string}>
     */
    public function recentlySold(int $limit = 6): array;

    /**
     * The open auction that ends first, with its cover.
     */
    public function endingNext(): ?Auction;
}
