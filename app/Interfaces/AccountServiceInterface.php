<?php

namespace App\Interfaces;

use Illuminate\Validation\ValidationException;

/**
 * Account deletion rules.
 */
interface AccountServiceInterface
{
    /**
     * @throws ValidationException when the user still has active auctions
     */
    public function assertCanDelete(int $userId): void;

    public function delete(int $userId): void;
}
