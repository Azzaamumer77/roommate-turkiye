<?php

namespace App\Policies;

use App\Domains\Identity\Permission;
use App\Domains\Property\Models\Property;
use App\Models\User;

/** Also governs a property's rooms, beds and occupancy records. */
class PropertyPolicy
{
    public function view(User $user, Property $property): bool
    {
        return $property->owner_id === $user->id || $user->can(Permission::ManageListings->value);
    }

    public function update(User $user, Property $property): bool
    {
        return $this->view($user, $property) && $property->archived_at === null;
    }
}
