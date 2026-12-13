<?php

namespace App\Domains\Occupancy\Models;

use App\Domains\Property\Models\Property;
use App\Domains\Reference\Models\Language;
use App\Domains\Reference\Models\Nationality;
use App\Domains\Reference\Models\University;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One resident's stay, described without a name.
 *
 * @property int $id
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable|null $ends_on
 */
class Occupancy extends Model
{
    public const AGGREGATE_PURPOSE = 'aggregate_statistics';

    public const NOTICE_VERSION = 'draft-1';

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    /** @param  Builder<Occupancy>  $query */
    public function scopeCurrent(Builder $query): void
    {
        $today = today()->toDateString();
        $query->where('starts_on', '<=', $today)
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $today));
    }

    /** @param  Builder<Occupancy>  $query */
    public function scopeConsented(Builder $query): void
    {
        $query->whereHas('consents', fn (Builder $q) => $q
            ->where('purpose', self::AGGREGATE_PURPOSE)
            ->whereNull('withdrawn_at'));
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** @return BelongsTo<University, $this> */
    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    /** @return BelongsTo<Nationality, $this> */
    public function nationality(): BelongsTo
    {
        return $this->belongsTo(Nationality::class);
    }

    /** @return BelongsToMany<Language, $this> */
    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(Language::class, 'language_occupancy');
    }

    /** @return HasMany<ConsentRecord, $this> */
    public function consents(): HasMany
    {
        return $this->hasMany(ConsentRecord::class);
    }
}
