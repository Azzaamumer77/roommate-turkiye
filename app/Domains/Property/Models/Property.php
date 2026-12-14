<?php

namespace App\Domains\Property\Models;

use App\Domains\Listing\Models\Listing;
use App\Domains\Media\Models\PropertyPhoto;
use App\Domains\Occupancy\Models\ResidentCount;
use App\Domains\Property\PublicLocation;
use App\Domains\Reference\Models\Amenity;
use App\Domains\Reference\Models\District;
use App\Domains\Reference\Models\HouseRule;
use App\Domains\Reference\Models\Neighborhood;
use App\Domains\Reference\Models\PropertyType;
use App\Domains\Reference\Models\Province;
use App\Domains\Reference\Models\University;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The physical home. What is offered to rent is a Listing.
 *
 * @property int $id
 * @property int $owner_id
 * @property int|null $residents_total
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string|null $public_latitude
 * @property string|null $public_longitude
 * @property CarbonImmutable|null $residents_updated_at
 */
class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    protected $guarded = ['id', 'owner_id', 'is_sample', 'archived_at', 'residents_total', 'residents_updated_by', 'residents_updated_at', 'public_latitude', 'public_longitude'];

    /** Never serialised by accident; the owner's form asks for them by name. */
    protected $hidden = ['latitude', 'longitude', 'address'];

    protected static function booted(): void
    {
        // Every way of saving a pin refreshes the public point with it.
        static::saving(function (Property $property) {
            [$lat, $lng] = $property->latitude === null || $property->longitude === null
                ? [null, null]
                : PublicLocation::of((float) $property->latitude, (float) $property->longitude);
            $property->forceFill(['public_latitude' => $lat, 'public_longitude' => $lng]);
        });
    }

    protected static function newFactory(): PropertyFactory
    {
        return PropertyFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_sample' => 'boolean', 'archived_at' => 'datetime', 'residents_total' => 'integer', 'residents_updated_at' => 'immutable_datetime'];
    }

    public function neighborhoodLabel(): ?string
    {
        return $this->neighborhood?->label() ?? $this->neighborhood_name;
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return BelongsTo<PropertyType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class, 'property_type_id');
    }

    /** @return BelongsTo<Province, $this> */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    /** @return BelongsTo<District, $this> */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /** @return BelongsTo<Neighborhood, $this> */
    public function neighborhood(): BelongsTo
    {
        return $this->belongsTo(Neighborhood::class);
    }

    /** @return HasMany<Room, $this> */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    /** @return HasMany<Listing, $this> */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /** Cover first.
     *
     * @return HasMany<PropertyPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(PropertyPhoto::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<ResidentCount, $this> */
    public function residentCounts(): HasMany
    {
        return $this->hasMany(ResidentCount::class);
    }

    /** @return BelongsTo<User, $this> */
    public function residentsUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'residents_updated_by');
    }

    /** @return BelongsToMany<Amenity, $this> */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'property_amenity');
    }

    /** @return BelongsToMany<HouseRule, $this> */
    public function houseRules(): BelongsToMany
    {
        return $this->belongsToMany(HouseRule::class, 'property_house_rule');
    }

    /** Universities the publisher says are nearby.
     *
     * @return BelongsToMany<University, $this>
     */
    public function universities(): BelongsToMany
    {
        return $this->belongsToMany(University::class, 'property_university');
    }
}
