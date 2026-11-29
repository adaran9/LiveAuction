<?php

namespace App\Services;

use App\Interfaces\WatchlistServiceInterface;
use App\Models\Auction;
use App\Models\WatchlistItem;
use Illuminate\Validation\ValidationException;

class WatchlistService implements WatchlistServiceInterface
{
    public function toggle(int $auctionId, int $userId): bool
    {
        $auction = Auction::query()->findOrFail($auctionId);

        if ($auction->seller_id === $userId) {
            throw ValidationException::withMessages(['watch' => __("You can't watch your own car.")]);
        }

        $deleted = WatchlistItem::query()->where('auction_id', $auctionId)->where('user_id', $userId)->delete();

        if ($deleted > 0) {
            return false;
        }

        WatchlistItem::create(['auction_id' => $auctionId, 'user_id' => $userId]);

        return true;
    }

    public function isWatching(int $auctionId, ?int $userId): bool
    {
        return $userId !== null
            && WatchlistItem::query()->where('auction_id', $auctionId)->where('user_id', $userId)->exists();
    }

    public function list(int $userId): array
    {
        $rows = Auction::query()
            ->whereIn('id', WatchlistItem::query()->where('user_id', $userId)->select('auction_id'))
            ->with('cover')
            ->orderBy('ends_at')
            ->get()
            ->map(fn (Auction $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'cover' => $a->cover?->url,
                'price' => $a->current_price ?? $a->starting_price,
                'current_price' => $a->current_price,
                'ends_at' => $a->ends_at->toIso8601String(),
                'ended' => $a->closed_at !== null || ! $a->ends_at->isFuture(),
            ])->all();

        return array_values($rows);
    }
}
