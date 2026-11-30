<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A seller's request for the "Verified seller" badge.
 *
 * @property int $id
 * @property int $user_id
 * @property string $phone
 * @property string|null $company
 * @property string $status pending | approved | rejected
 * @property string|null $note
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['user_id', 'phone', 'company'])]
class VerificationRequest extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
