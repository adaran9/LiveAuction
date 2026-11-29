<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Public, anonymous outcome of an auction (cents). Sent once, after commit.
 */
class AuctionEnded implements ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable;

    public function __construct(
        public readonly int $auctionId,
        public readonly ?int $finalPrice,
        public readonly bool $sold,
        public readonly ?bool $reserveMet,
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
        return 'AuctionEnded';
    }

    /**
     * @return array{final_price: int|null, sold: bool, reserve_met: bool|null}
     */
    public function broadcastWith(): array
    {
        return [
            'final_price' => $this->finalPrice,
            'sold' => $this->sold,
            'reserve_met' => $this->reserveMet,
        ];
    }
}
