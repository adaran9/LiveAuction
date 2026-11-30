<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A bidder's private maximum on one auction (cents). Read only by BidService.
 *
 * @property int $id
 * @property int $auction_id
 * @property int $user_id
 * @property int $amount
 * @property CarbonImmutable $set_at
 */
#[Fillable(['auction_id', 'user_id', 'amount', 'set_at'])]
class MaxBid extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'integer', 'set_at' => 'immutable_datetime'];
    }
}
