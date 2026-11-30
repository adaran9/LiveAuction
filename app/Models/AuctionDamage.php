<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $auction_id
 * @property string $zone App\Enums\DamageZone
 * @property string $type App\Enums\DamageType
 * @property string $severity App\Enums\DamageSeverity
 * @property string|null $note
 */
#[Fillable(['zone', 'type', 'severity', 'note'])]
class AuctionDamage extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $hidden = ['auction_id'];
}
