<?php

namespace App\Policies;

use App\Domains\Identity\Permission;
use App\Domains\Messaging\Models\Inquiry;
use App\Models\User;

class InquiryPolicy
{
    /** The two people; admins for support; moderators only once it is reported. */
    public function view(User $user, Inquiry $inquiry): bool
    {
        return $this->takePart($user, $inquiry)
            || $user->can(Permission::SupportInquiries->value)
            || ($user->can(Permission::ModerateListings->value) && $inquiry->reports()->exists());
    }

    /** Report and block. */
    public function takePart(User $user, Inquiry $inquiry): bool
    {
        return $user->id === $inquiry->seeker_id || $user->id === $inquiry->publisher_id;
    }

    /** Reply and change status. */
    public function respond(User $user, Inquiry $inquiry): bool
    {
        return $user->id === $inquiry->publisher_id;
    }
}
