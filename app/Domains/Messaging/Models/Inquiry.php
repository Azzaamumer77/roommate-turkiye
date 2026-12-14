<?php

namespace App\Domains\Messaging\Models;

use App\Domains\Listing\Models\Listing;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One question from a seeker about a listing.
 *
 * @property int $id
 * @property int $listing_id
 * @property int $publisher_id
 * @property int $seeker_id
 * @property string $type
 * @property string $message
 * @property string|null $phone
 * @property bool $phone_on_whatsapp
 * @property string $status
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable|null $closed_at
 * @property Listing $listing
 * @property User $seeker
 * @property User $publisher
 */
class Inquiry extends Model
{
    public const TYPES = ['availability', 'viewing', 'price', 'other'];

    public const STATUSES = ['new', 'read', 'replied', 'closed'];

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['phone_on_whatsapp' => 'boolean', 'created_at' => 'immutable_datetime', 'closed_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Listing, $this> */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** @return BelongsTo<User, $this> */
    public function seeker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seeker_id');
    }

    /** @return BelongsTo<User, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publisher_id');
    }

    /** @return HasMany<InquiryReply, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(InquiryReply::class)->orderBy('id');
    }

    /** @return HasMany<UserReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(UserReport::class);
    }
}
