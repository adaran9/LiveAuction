<?php

namespace App\Interfaces;

use Illuminate\Validation\ValidationException;

/** "Verified seller": the seller asks, an admin approves or rejects. */
interface VerificationServiceInterface
{
    /**
     * @return array{verified: bool, status: string|null, note: string|null}
     */
    public function statusFor(int $userId): array;

    /**
     * @throws ValidationException on `phone` when already verified or already waiting
     */
    public function request(int $userId, string $phone, ?string $company): void;

    /**
     * @return list<array{id: int, phone: string, company: string|null, created_at: string|null, user: array{id: int, name: string, email: string}}>
     */
    public function pending(): array;

    public function approve(int $requestId, int $adminId): void;

    public function reject(int $requestId, int $adminId, string $note): void;

    public function pendingCount(): int;
}
