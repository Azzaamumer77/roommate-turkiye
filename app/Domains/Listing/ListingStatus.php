<?php

namespace App\Domains\Listing;

enum ListingStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Published = 'published';
    case Rejected = 'rejected';
    case Paused = 'paused';
    case Rented = 'rented';
    case Expired = 'expired';

    /** @return list<self> statuses this one may move to */
    public function next(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            self::Submitted => [self::Approved, self::Rejected, self::Draft],
            self::Approved => [self::Published, self::Rejected, self::Submitted, self::Draft],
            self::Published => [self::Paused, self::Rented, self::Expired, self::Rejected, self::Submitted],
            self::Paused => [self::Published, self::Rented, self::Expired, self::Rejected, self::Submitted],
            self::Rejected, self::Expired => [self::Submitted],
            self::Rented => [],
        };
    }

    /** A live listing keeps its units, so nobody else can offer them. */
    public function holdsUnits(): bool
    {
        return $this === self::Published || $this === self::Paused;
    }
}
