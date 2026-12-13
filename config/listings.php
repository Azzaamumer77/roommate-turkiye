<?php

return [
    'lifetime_days' => (int) env('LISTING_LIFETIME_DAYS', 60),

    // Off until the verification process is decided. When on, only publishers
    // verified by staff can submit or publish.
    'require_verified_publisher' => (bool) env('LISTING_REQUIRE_VERIFIED_PUBLISHER', false),
];
