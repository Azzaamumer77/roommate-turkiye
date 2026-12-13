<?php

namespace App\Domains\Reference\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property string|null $name
 * @property array<string, string>|null $names
 * @property bool $is_active
 */
abstract class ReferenceModel extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['names' => 'array', 'is_active' => 'boolean'];
    }

    /** @param  Builder<static>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_active'), true);
    }

    /** Name in the given or current language, falling back to the proper name. */
    public function label(?string $locale = null): string
    {
        $names = $this->names ?? [];

        return $names[$locale ?? app()->getLocale()] ?? $this->name ?? $names['en'] ?? $this->code;
    }
}
