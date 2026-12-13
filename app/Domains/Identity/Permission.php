<?php

namespace App\Domains\Identity;

enum Permission: string
{
    case AccessAdmin = 'admin.access';
    case ViewUsers = 'users.view';
    case ManageListings = 'listings.manage';
    case ViewAnalytics = 'analytics.view';
    case ManageSettings = 'settings.manage';
}
