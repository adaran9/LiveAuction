<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One step of the price negotiation after an auction ended below its reserve. Amount in cents.
 *
 * @property int $id
 * @property int $auction_id
 * @property string $from_role seller | buyer
 * @property int $amount
 * @property string $status pending | accepted | declined | countered
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['auction_id', 'from_role', 'amount', 'status'])]
class Offer extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
