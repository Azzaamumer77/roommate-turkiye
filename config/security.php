<?php

return [
    // Staff must have two-factor authentication or a passkey. On in production.
    'staff_two_factor' => (bool) env('STAFF_REQUIRE_TWO_FACTOR', false),

    // Addresses of the load balancer or proxy in front, comma separated.
    'trusted_proxies' => env('TRUSTED_PROXIES'),
];
