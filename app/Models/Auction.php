<?php

namespace App\Models;

use App\Enums\BodyType;
use App\Enums\Fuel;
use App\Enums\Transmission;
use Carbon\CarbonImmutable;
use Database\Factories\AuctionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Prices are integer cents.
 *
 * @property int $id
 * @property int|null $seller_id
 * @property int|null $winner_id
 * @property string $title
 * @property string $description
 * @property int $starting_price
 * @property int $min_increment
 * @property int|null $current_price
 * @property int|null $leader_id
 * @property int|null $reserve_price
 * @property int|null $buy_now_price
 * @property CarbonImmutable $ends_at
 * @property CarbonImmutable|null $closed_at
 * @property string $make
 * @property string $model
 * @property string|null $variant
 * @property CarbonImmutable $first_registration
 * @property int $mileage_km
 * @property Fuel $fuel
 * @property Transmission $transmission
 * @property int $power_kw
 * @property int|null $engine_cc
 * @property BodyType $body_type
 * @property string $color
 * @property int $doors
 * @property int $seats
 * @property string|null $vin
 * @property string $location
 * @property string|null $country ISO-2
 * @property CarbonImmutable|null $hidden_at
 * @property string|null $hidden_reason
 * @property list<string> $equipment App\Enums\Equipment values
 * @property bool $damaged
 * @property-read int|null $bids_count
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'seller_id', 'title', 'description', 'starting_price', 'min_increment', 'reserve_price', 'buy_now_price', 'ends_at',
    'make', 'model', 'variant', 'first_registration', 'mileage_km', 'fuel', 'transmission',
    'power_kw', 'engine_cc', 'body_type', 'color', 'doors', 'seats', 'vin', 'location', 'country', 'damaged', 'equipment',
])]
// Never serialized to buyers: the reserve is secret and the winner is anonymous.
#[Hidden(['reserve_price', 'winner_id'])]
class Auction extends Model
{
    /** @use HasFactory<AuctionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starting_price' => 'integer',
            'min_increment' => 'integer',
            'current_price' => 'integer',
            'leader_id' => 'integer',
            'equipment' => 'array',
            'reserve_price' => 'integer',
            'buy_now_price' => 'integer',
            'ends_at' => 'datetime',
            'closed_at' => 'datetime',
            'hidden_at' => 'datetime',
            'first_registration' => 'date',
            'mileage_km' => 'integer',
            'fuel' => Fuel::class,
            'transmission' => Transmission::class,
            'power_kw' => 'integer',
            'engine_cc' => 'integer',
            'body_type' => BodyType::class,
            'doors' => 'integer',
            'seats' => 'integer',
            'damaged' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    /**
     * @return HasMany<AuctionDamage, $this>
     */
    public function damages(): HasMany
    {
        return $this->hasMany(AuctionDamage::class)->orderBy('id');
    }

    /**
     * @return HasMany<AuctionImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(AuctionImage::class)->orderBy('position');
    }

    /**
     * @return HasMany<Bid, $this>
     */
    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class);
    }

    /**
     * The first photo, for listings that only need the cover.
     *
     * @return HasOne<AuctionImage, $this>
     */
    public function cover(): HasOne
    {
        return $this->hasOne(AuctionImage::class)->ofMany('position', 'min');
    }

    /**
     * Visible to the public: not hidden by an admin, seller not blocked.
     *
     * @param  Builder<Auction>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->whereNull('hidden_at')
            ->whereDoesntHave('seller', fn (Builder $q) => $q->whereNotNull('blocked_at'));
    }

    /**
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Auctions still taking bids (and listed).
     *
     * @param  Builder<Auction>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        // Listings of blocked sellers leave the catalogue.
        $query->where('ends_at', '>', now())->listed();
    }
}
