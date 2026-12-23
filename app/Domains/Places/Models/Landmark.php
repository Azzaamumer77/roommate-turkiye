<?php

namespace App\Domains\Places\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * A curated landmark, verified against OpenStreetMap, with its real shape.
 *
 * @property int $id
 * @property string $slug
 * @property string $kind
 * @property string $place_group
 * @property int $tier
 * @property string $name
 * @property array<string, string>|null $names
 * @property string|null $wikidata
 * @property array<string, string>|null $wikidata_labels
 * @property list<string> $osm_refs
 * @property string $geometry_kind
 * @property list<array{k: string, c: list<array{float, float}>}> $parts
 * @property Carbon $verified_at
 */
class Landmark extends Model
{
    public const VERSION_KEY = 'landmarks.version';

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'names' => 'array',
            'wikidata_labels' => 'array',
            'osm_refs' => 'array',
            'parts' => 'array',
            'tier' => 'integer',
            'verified_at' => 'datetime',
            'source_timestamp' => 'datetime',
            'wikidata_checked_at' => 'datetime',
        ];
    }

    /**
     * Changes whenever the curated list changes, and is part of every cached
     * nearby answer, so edits show up without clearing anything by hand.
     */
    public static function version(): string
    {
        return Cache::rememberForever(self::VERSION_KEY, fn () => (string) (static::query()->max('updated_at') ?? '0').':'.static::query()->count());
    }

    public static function touchVersion(): void
    {
        Cache::forget(self::VERSION_KEY);
    }
}
