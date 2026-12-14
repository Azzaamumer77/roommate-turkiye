<?php

namespace App\Domains\Identity;

enum Permission: string
{
    case AccessAdmin = 'admin.access';
    case ViewUsers = 'users.view';
    case ManageListings = 'listings.manage';
    case ViewAnalytics = 'analytics.view';
    case ManageReference = 'reference.manage';
    case ModerateListings = 'listings.moderate';
    case ManageSettings = 'settings.manage';
    case SupportInquiries = 'inquiries.support';
}
