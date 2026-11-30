<?php

namespace App\Interfaces;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

interface QuestionServiceInterface
{
    /**
     * Answered first (newest answer first), then open questions. No identities.
     *
     * @return list<array{id: int, body: string, answer: string|null, asked_at: string|null, answered_at: string|null}>
     */
    public function forAuction(int $auctionId): array;

    /**
     * @throws ValidationException on `body` for the seller or an ended auction
     */
    public function ask(int $auctionId, int $userId, string $body): void;

    /**
     * @throws AuthorizationException when the user is not the seller
     * @throws ValidationException on `answer` when already answered
     */
    public function answer(int $questionId, int $userId, string $answer): void;
}
