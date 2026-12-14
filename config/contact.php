<?php

// Limits against spam. Counted from the stored inquiries of one sender.
return [
    'per_ten_minutes' => (int) env('CONTACT_PER_TEN_MINUTES', 5),
    'per_day' => (int) env('CONTACT_PER_DAY', 20),
    'per_listing_per_day' => (int) env('CONTACT_PER_LISTING_PER_DAY', 2),

    // Pending legal review. See docs/CONTACT.md.
    'retention' => [
        // The daily cleanup deletes nothing until this is switched on.
        'enabled' => (bool) env('CONTACT_RETENTION_ENABLED', false),
        // After an inquiry is closed.
        'months' => (int) env('CONTACT_RETENTION_MONTHS', 12),
        // After a report is resolved or dismissed. 0 keeps reports.
        'report_months' => (int) env('CONTACT_REPORT_RETENTION_MONTHS', 24),
    ],
];
