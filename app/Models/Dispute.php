<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A buyer's complaint about a paid purchase, decided by an admin.
 *
 * @property int $id
 * @property int $payment_id
 * @property int $auction_id
 * @property int|null $buyer_id
 * @property string $reason
 * @property string $description
 * @property string $status open | refunded | rejected
 * @property string|null $resolution_note
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['payment_id', 'auction_id', 'buyer_id', 'reason', 'description'])]
class Dispute extends Model
{
    public const REASONS = ['not_as_described', 'not_delivered', 'damaged', 'other'];

    /** Days after paying during which a dispute can be opened. */
    public const WINDOW_DAYS = 7;

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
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
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }
}
