<?php

namespace App\Domains\Places\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $area
 * @property string $status running, ready (validated), active, superseded or failed
 * @property int $places_count
 * @property string|null $source_name
 * @property Carbon|null $source_timestamp
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $activated_at
 * @property float|null $min_latitude
 * @property float|null $max_latitude
 * @property float|null $min_longitude
 * @property float|null $max_longitude
 * @property string|null $error
 */
class PlaceImport extends Model
{
    public const RUNNING = 'running';

    public const ACTIVE = 'active';

    public const SUPERSEDED = 'superseded';

    public const FAILED = 'failed';

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'source_timestamp' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'activated_at' => 'datetime',
            'min_latitude' => 'float',
            'max_latitude' => 'float',
            'min_longitude' => 'float',
            'max_longitude' => 'float',
        ];
    }

    /** @return HasMany<Place, $this> */
    public function places(): HasMany
    {
        return $this->hasMany(Place::class, 'import_id');
    }

    public static function active(): ?self
    {
        return static::query()->where('status', self::ACTIVE)->latest('activated_at')->first();
    }

    public function covers(float $latitude, float $longitude): bool
    {
        return $this->min_latitude !== null
            && $latitude >= $this->min_latitude && $latitude <= $this->max_latitude
            && $longitude >= $this->min_longitude && $longitude <= $this->max_longitude;
    }
}
