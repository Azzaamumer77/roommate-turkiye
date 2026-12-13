<?php

namespace App\Policies;

use App\Domains\Identity\Permission;
use App\Domains\Listing\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    public function view(User $user, Listing $listing): bool
    {
        return $listing->publisher_id === $user->id || $user->can(Permission::ManageListings->value);
    }

    public function update(User $user, Listing $listing): bool
    {
        return $this->view($user, $listing) && $listing->archived_at === null;
    }

    /** Publishing, pausing and marking rented belong to the publisher alone. */
    public function operate(User $user, Listing $listing): bool
    {
        return $listing->publisher_id === $user->id && $listing->archived_at === null;
    }

    /** Nobody moderates their own listing. */
    public function moderate(User $user, Listing $listing): bool
    {
        return $user->can(Permission::ModerateListings->value) && $listing->publisher_id !== $user->id;
    }
}
