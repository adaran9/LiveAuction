<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A buyer's question on a listing and the seller's answer. The asker is never shown.
 *
 * @property int $id
 * @property int $auction_id
 * @property int|null $user_id
 * @property string $body
 * @property string|null $answer
 * @property CarbonImmutable|null $answered_at
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['auction_id', 'user_id', 'body'])]
class Question extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['answered_at' => 'datetime'];
    }
}
