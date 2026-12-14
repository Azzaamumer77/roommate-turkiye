<?php

return [
    // Reported resident groups smaller than this are never published.
    'min_group' => (int) env('PRIVACY_MIN_GROUP', 3),
];
