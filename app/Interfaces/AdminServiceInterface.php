<?php

namespace App\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/** Back office: platform numbers and user management. */
interface AdminServiceInterface
{
    /**
     * Totals for the dashboard (money in cents). `earned` = commissions + auction fees on paid cars.
     *
     * @return array{sold: int, volume: int, earned: int, awaitingPayment: int, overdue: int, live: int, users: int, blocked: int, openReports: int, pendingVerifications: int, openDisputes: int}
     */
    public function stats(): array;

    /**
     * @return LengthAwarePaginator<int, array{id: int, name: string, email: string, is_admin: bool, blocked_at: string|null, blocked_reason: string|null, verified: bool, created_at: string|null}>
     */
    public function users(?string $search, int $perPage = 25): LengthAwarePaginator;

    /**
     * @throws ValidationException on `user` for yourself or another admin
     */
    public function block(int $userId, int $adminId, string $reason): void;

    public function unblock(int $userId): void;
}
