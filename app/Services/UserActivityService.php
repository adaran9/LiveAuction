<?php

namespace App\Services;

use App\Interfaces\AuctionServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use App\Interfaces\UserActivityServiceInterface;
use App\Models\Auction;
use Illuminate\Database\Eloquent\Builder;

class UserActivityService implements UserActivityServiceInterface
{
    public function __construct(
        private readonly AuctionServiceInterface $auctions,
        private readonly PaymentServiceInterface $payments,
    ) {}

    public function myBids(int $userId): array
    {
        $mine = fn (Builder $q) => $q->where('user_id', $userId);
        $this->closeExpired(Auction::query()->whereHas('bids', $mine));

        $groups = ['active' => [], 'won' => [], 'lost' => []];

        Auction::query()
            ->whereHas('bids', $mine)
            ->with('cover')
            ->withMax(['bids as my_bid' => $mine], 'amount')
            ->orderBy('ends_at')
            ->get()
            ->each(function (Auction $a) use ($userId, &$groups) {
                $myBid = (int) $a->getAttribute('my_bid');

                [$group, $status] = match (true) {
                    $a->closed_at !== null && $a->winner_id === $userId => ['won', 'won'],
                    $a->closed_at !== null => ['lost', 'lost'],
                    $myBid === $a->current_price => ['active', 'leading'],
                    default => ['active', 'outbid'],
                };

                $groups[$group][] = [...$this->row($a), 'my_bid' => $myBid, 'status' => $status];
            });

        $payments = $this->payments->statusFor(array_column($groups['won'], 'id'));
        $groups['won'] = array_map(fn (array $row) => [...$row, 'payment' => $payments[$row['id']] ?? null], $groups['won']);

        return $groups;
    }

    public function myListings(int $sellerId): array
    {
        $this->closeExpired(Auction::query()->where('seller_id', $sellerId));

        $auctions = Auction::query()
            ->where('seller_id', $sellerId)
            ->with('cover')
            ->withCount('bids')
            ->latest()
            ->get();
        $payments = $this->payments->statusFor(array_values(array_map(intval(...), $auctions->modelKeys())));

        $rows = $auctions->map(fn (Auction $a) => [
            ...$this->row($a),
            'bids_count' => (int) $a->bids_count,
            'reserve_price' => $a->reserve_price,
            'payment_status' => $payments[$a->id]['status'] ?? null,
            'status' => match (true) {
                $a->closed_at === null => 'active',
                $a->winner_id !== null => 'sold',
                default => 'unsold',
            },
        ])->all();

        return array_values($rows);
    }

    /**
     * Ended auctions in these lists get their final result now (same idempotent close as the scheduler).
     *
     * @param  Builder<Auction>  $query
     */
    private function closeExpired(Builder $query): void
    {
        $query->whereNull('closed_at')->where('ends_at', '<=', now())->pluck('id')
            ->each(fn (int $id) => $this->auctions->close($id));
    }

    /**
     * @return array{id: int, title: string, cover: string|null, current_price: int|null, starting_price: int, ends_at: string}
     */
    private function row(Auction $a): array
    {
        return [
            'id' => $a->id,
            'title' => $a->title,
            'cover' => $a->cover?->url,
            'current_price' => $a->current_price,
            'starting_price' => $a->starting_price,
            'ends_at' => $a->ends_at->toIso8601String(),
        ];
    }
}
