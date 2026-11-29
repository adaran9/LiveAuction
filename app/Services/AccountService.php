<?php

namespace App\Services;

use App\Interfaces\AccountServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use App\Models\Auction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AccountService implements AccountServiceInterface
{
    public function __construct(private readonly PaymentServiceInterface $payments) {}

    public function assertCanDelete(int $userId): void
    {
        // Until closing records the winner, the seller must stay.
        $hasActiveAuctions = Auction::query()
            ->where('seller_id', $userId)
            ->whereNull('closed_at')
            ->exists();

        if ($hasActiveAuctions) {
            throw ValidationException::withMessages([
                'account' => __('You have active auctions. You can delete your account after they end.'),
            ]);
        }

        // Until the auction is closed (winner recorded), the leader must stay.
        $leadsUnclosedAuction = Auction::query()
            ->whereNull('closed_at')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('bids')
                ->whereColumn('bids.auction_id', 'auctions.id')
                ->whereColumn('bids.amount', 'auctions.current_price')
                ->where('bids.user_id', $userId))
            ->exists();

        if ($this->payments->hasPending($userId)) {
            throw ValidationException::withMessages(['account' => __('You have a payment to complete.')]);
        }

        if ($leadsUnclosedAuction) {
            throw ValidationException::withMessages([
                'account' => __('You are the highest bidder on an auction that has not closed yet.'),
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
