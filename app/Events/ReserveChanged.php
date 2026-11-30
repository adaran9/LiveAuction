<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The seller lowered or removed the reserve. Only the met / not met state is public.
 */
class ReserveChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable;

    public function __construct(public readonly int $auctionId, public readonly ?bool $reserveMet) {}

    /**
     * @return list<Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel("auctions.{$this->auctionId}")];
    }

    public function broadcastAs(): string
    {
        return 'ReserveChanged';
    }

    /**
     * @return array{reserve_met: bool|null}
     */
    public function broadcastWith(): array
    {
        return ['reserve_met' => $this->reserveMet];
    }
}
