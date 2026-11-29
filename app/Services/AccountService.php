<?php

namespace App\Services;

use App\Interfaces\AccountServiceInterface;
use App\Models\Auction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AccountService implements AccountServiceInterface
{
    public function assertCanDelete(int $userId): void
    {
        $hasActiveAuctions = Auction::query()
            ->where('seller_id', $userId)
            ->where('ends_at', '>', now())
            ->exists();

        if ($hasActiveAuctions) {
            throw ValidationException::withMessages([
                'account' => __('You have active auctions. You can delete your account after they end.'),
            ]);
        }
    }

    public function delete(int $userId): void
    {
        $this->assertCanDelete($userId);

        // Ended auctions keep their history; seller_id becomes null (FK nullOnDelete).
        User::query()->whereKey($userId)->delete();
    }
}
