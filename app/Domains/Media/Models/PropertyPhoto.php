<?php

namespace App\Domains\Media\Models;

use App\Domains\Property\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $uuid
 * @property int $property_id
 * @property int $position
 * @property Property $property
 */
class PropertyPhoto extends Model
{
    protected $guarded = ['id'];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function path(string $variant): string
    {
        return "{$this->uuid}/$variant.webp";
    }

    /** The address the browser uses. It checks who is asking. */
    public function url(string $variant): string
    {
        return "/media/{$this->uuid}/$variant.webp";
    }

    /** @return array{large: string, card: string, thumb: string} */
    public function urls(): array
    {
        return ['large' => $this->url('large'), 'card' => $this->url('card'), 'thumb' => $this->url('thumb')];
    }
}
