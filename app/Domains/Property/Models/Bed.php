<?php

namespace App\Domains\Property\Models;

use Database\Factories\BedFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bed extends Model
{
    /** @use HasFactory<BedFactory> */
    use HasFactory;

    protected $guarded = ['id', 'room_id'];

    protected static function newFactory(): BedFactory
    {
        return BedFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_available' => 'boolean'];
    }

    public function isFree(): bool
    {
        return $this->is_available && $this->occupancy_status === 'vacant';
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
