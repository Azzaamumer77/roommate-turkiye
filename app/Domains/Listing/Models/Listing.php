<?php

namespace App\Domains\Listing\Models;

use App\Domains\Analytics\EventName;
use App\Domains\Analytics\EventRecorder;
use App\Domains\Listing\ListingStatus;
use App\Domains\Property\Models\Bed;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\Room;
use App\Domains\Reference\Models\ListingType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $publisher_id
 * @property int $property_id
 * @property ListingStatus $status
 * @property string $title
 * @property string|null $whatsapp
 * @property string $rent
 * @property string $deposit
 * @property string $commission
 * @property string $currency
 * @property CarbonImmutable $available_from
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $suspended_at
 * @property CarbonImmutable|null $archived_at
 */
class Listing extends Model
{
    /** @use HasFactory<ListingFactory> */
    use HasFactory;

    public const PRICE_FIELDS = ['rent', 'deposit', 'commission'];

    // Status and moderation fields change only through ListingWorkflow.
    protected $guarded = ['id', 'publisher_id', 'status', 'rejection_reason', 'published_at', 'expires_at', 'suspended_at', 'archived_at', 'is_sample'];

    protected $attributes = ['status' => 'draft', 'currency' => 'TRY', 'deposit' => 0, 'commission' => 0];

    protected static function newFactory(): ListingFactory
    {
        return ListingFactory::new();
    }

    protected static function booted(): void
    {
        static::created(function (Listing $listing) {
            $listing->recordPrice();
            app(EventRecorder::class)->record(EventName::ListingCreated, $listing->id);
        });

        static::updated(function (Listing $listing) {
            if (! $listing->wasChanged(self::PRICE_FIELDS)) {
                return;
            }

            $listing->recordPrice();
            app(EventRecorder::class)->record(EventName::ListingPriceChanged, $listing->id, [
                'rent' => $listing->rent, 'currency' => $listing->currency,
            ]);
        });
    }

    private function recordPrice(): void
    {
        DB::table('listing_price_history')->insert([
            'listing_id' => $this->id,
            'rent' => $this->rent,
            'deposit' => $this->deposit,
            'commission' => $this->commission,
            'currency' => $this->currency,
            'changed_by' => auth()->id(),
            'created_at' => now(),
        ]);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ListingStatus::class,
            'rent' => 'decimal:2',
            'deposit' => 'decimal:2',
            'commission' => 'decimal:2',
            'bills_included' => 'boolean',
            'is_sample' => 'boolean',
            'available_from' => 'date',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'suspended_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * What anyone may see without logging in.
     *
     * @param  Builder<Listing>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('listings.status', ListingStatus::Published->value)
            ->whereNull('listings.suspended_at')
            ->whereNull('listings.archived_at')
            ->where('listings.expires_at', '>', now())
            ->whereHas('publisher', fn (Builder $q) => $q->whereNull('publishing_suspended_at'))
            ->whereHas('property', fn (Builder $q) => $q->whereNull('archived_at'));
    }

    public function isVisible(): bool
    {
        return self::query()->visible()->whereKey($this->id)->exists();
    }

    /** @return BelongsTo<User, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publisher_id');
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return BelongsTo<Bed, $this> */
    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class);
    }

    /** @return BelongsTo<ListingType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(ListingType::class, 'listing_type_id');
    }

    /** @return HasMany<ListingReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(ListingReport::class);
    }
}
