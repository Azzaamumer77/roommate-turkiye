<?php

// Shown on the contact page and footer only when filled in. Nothing is invented.
return [
    'contact_email' => env('SITE_CONTACT_EMAIL'),
    'contact_phone' => env('SITE_CONTACT_PHONE'),
    'social' => array_filter([
        'Instagram' => env('SITE_INSTAGRAM_URL'),
        'Facebook' => env('SITE_FACEBOOK_URL'),
        'X' => env('SITE_X_URL'),
        'LinkedIn' => env('SITE_LINKEDIN_URL'),
    ]),
    // Provinces offered on the home page, by official plate code, with districts.
    'featured_locations' => [
        '34' => ['Kadıköy', 'Beşiktaş', 'Şişli', 'Üsküdar', 'Fatih'],
        '06' => ['Çankaya', 'Keçiören', 'Yenimahalle'],
        '35' => ['Bornova', 'Konak', 'Karşıyaka'],
        '16' => ['Nilüfer', 'Osmangazi'],
        '26' => ['Tepebaşı', 'Odunpazarı'],
        '07' => ['Muratpaşa', 'Konyaaltı'],
    ],
];
