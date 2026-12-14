<?php

// Limits against spam. Counted from the stored inquiries of one sender.
return [
    'per_ten_minutes' => (int) env('CONTACT_PER_TEN_MINUTES', 5),
    'per_day' => (int) env('CONTACT_PER_DAY', 20),
    'per_listing_per_day' => (int) env('CONTACT_PER_LISTING_PER_DAY', 2),
];
