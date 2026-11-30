<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A user's report about a listing, handled by an admin.
 *
 * @property int $id
 * @property int $auction_id
 * @property int|null $user_id
 * @property string $reason
 * @property string|null $note
 * @property string $status open | dismissed | actioned
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['auction_id', 'user_id', 'reason', 'note'])]
class Report extends Model
{
    public const REASONS = ['fraud', 'wrong_info', 'offensive', 'duplicate', 'other'];

    /**
     * @return BelongsTo<Auction, $this>
     */
    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }
}
