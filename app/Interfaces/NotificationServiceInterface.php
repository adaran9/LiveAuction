<?php

namespace App\Interfaces;

/**
 * The header bell: in-app notifications of one user.
 */
interface NotificationServiceInterface
{
    /**
     * @return array{unread: int, latest: list<array{id: string, message: string, url: string, read: bool, created_at: string|null}>}
     */
    public function forBell(int $userId, int $limit = 10): array;

    public function markAllRead(int $userId): void;
}
