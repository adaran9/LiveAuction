<?php

namespace App\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/** Reports from users and the admin's hide / restore decisions on listings. */
interface ModerationServiceInterface
{
    /**
     * @throws ValidationException on `reason` for the seller or a repeated open report
     */
    public function report(int $auctionId, int $userId, string $reason, ?string $note): void;

    /**
     * Open reports first, newest first. Reporters are not named.
     *
     * @return list<array{id: int, reason: string, note: string|null, status: string, created_at: string|null, auction: array{id: int, title: string, hidden: bool}}>
     */
    public function openReports(): array;

    public function dismiss(int $reportId, int $adminId): void;

    /** Hide a listing, close its open reports as acted on, tell the seller. */
    public function hide(int $auctionId, int $adminId, string $reason): void;

    public function restore(int $auctionId): void;

    /**
     * Every listing for the admin, hidden ones included.
     *
     * @return LengthAwarePaginator<int, array{id: int, title: string, seller: string|null, ends_at: string, closed: bool, hidden_at: string|null, hidden_reason: string|null, open_reports: int}>
     */
    public function listings(?string $search, bool $hiddenOnly, int $perPage = 25): LengthAwarePaginator;

    public function openReportCount(): int;
}
