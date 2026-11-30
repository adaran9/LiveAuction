<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string|null $card_brand
 * @property string|null $card_last4
 * @property string|null $card_token
 * @property string $guarantee_status none | held | forfeited
 * @property bool $is_admin
 * @property Carbon|null $blocked_at
 * @property string|null $blocked_reason
 * @property Carbon|null $verified_at
 * @property int|null $guarantee_amount
 * @property string|null $guarantee_reference
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
// Billing fields never go to the browser with auth.user; BillingService sends what a page needs.
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'card_brand', 'card_last4', 'card_token', 'guarantee_status', 'guarantee_amount', 'guarantee_reference', 'blocked_reason'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'guarantee_amount' => 'integer',
            'is_admin' => 'boolean',
            'blocked_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
}
