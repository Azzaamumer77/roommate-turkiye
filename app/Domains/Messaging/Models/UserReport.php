<?php

namespace App\Domains\Messaging\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $inquiry_id
 * @property int|null $reported_id
 * @property string $reason
 * @property string|null $details
 * @property string $status
 * @property CarbonImmutable|null $created_at
 * @property User|null $reported
 */
class UserReport extends Model
{
    public const REASONS = ['spam', 'abuse', 'fraud', 'other'];

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function reported(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_id');
    }

    /** @return BelongsTo<Inquiry, $this> */
    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }
}
