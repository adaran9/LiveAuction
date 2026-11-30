<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Public, anonymous: scalars only, never a user id or name. Money in cents.
 * Broadcast after commit; a broadcaster failure is rescued so the bid still stands.
 */
class BidPlaced implements ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable;

    public function __construct(
        public readonly int $auctionId,
        public readonly int $amount,
        public readonly int $minNextBid,
        public readonly int $bidderNo,
        public readonly int $bidCount,
        public readonly string $endsAt,
        public readonly string $createdAt,
        public readonly ?bool $reserveMet = null,
        /** @var list<array{amount: int, bidder_no: int, created_at: string|null}> new visible bids, oldest first */
        public readonly array $rows = [],
    ) {}

    /**
     * @return list<Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel("auctions.{$this->auctionId}")];
    }

    public function broadcastAs(): string
    {
        return 'BidPlaced';
    }

    /**
     * @return array{amount: int, min_next_bid: int, bidder_no: int, bid_count: int, ends_at: string, created_at: string, reserve_met: bool|null, rows: list<array{amount: int, bidder_no: int, created_at: string|null}>}
     */
    public function broadcastWith(): array
    {
        return [
            'amount' => $this->amount,
            'min_next_bid' => $this->minNextBid,
            'bidder_no' => $this->bidderNo,
            'bid_count' => $this->bidCount,
            'ends_at' => $this->endsAt,
            'created_at' => $this->createdAt,
            'reserve_met' => $this->reserveMet,
            'rows' => $this->rows,
        ];
    }
}
