<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Simulated payment for a won auction. Amount in cents; status pending | paid | refunded.
 *
 * @property int $id
 * @property int $auction_id
 * @property int|null $user_id
 * @property int $amount hammer price paid to the seller
 * @property int|null $commission
 * @property int|null $auction_fee
 * @property int|null $vat
 * @property int|null $transport
 * @property string|null $destination_country
 * @property int|null $total what the buyer paid: amount + commission + fee + VAT + transport
 * @property string $status
 * @property string|null $reference
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $due_at
 * @property CarbonImmutable|null $refunded_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['auction_id', 'user_id', 'amount', 'status', 'due_at'])]
class Payment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'commission' => 'integer',
            'auction_fee' => 'integer',
            'vat' => 'integer',
            'transport' => 'integer',
            'total' => 'integer',
            'paid_at' => 'datetime',
            'due_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Auction, $this>
     */
    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }
}
