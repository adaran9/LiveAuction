<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\BidFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Amount is integer cents. bidder_no is the public "Bidder N" label, stable per auction.
 *
 * @property int $id
 * @property int $auction_id
 * @property int|null $user_id
 * @property int $bidder_no
 * @property int $amount
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['auction_id', 'user_id', 'bidder_no', 'amount'])]
class Bid extends Model
{
    /** @use HasFactory<BidFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'bidder_no' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Auction, $this>
     */
    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
