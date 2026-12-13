<?php

namespace App\Domains\Identity;

enum StaffRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Moderator = 'moderator';
    case Analyst = 'analyst';

    /** @return list<Permission> */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin, self::Admin => Permission::cases(),
            self::Moderator => [Permission::AccessAdmin, Permission::ManageListings, Permission::ModerateListings],
            self::Analyst => [Permission::AccessAdmin, Permission::ViewAnalytics],
        };
    }
}
