<?php

return [
    // Household statistics are hidden unless these thresholds are met.
    'min_contributors' => (int) env('PRIVACY_MIN_CONTRIBUTORS', 3),
    'min_group' => (int) env('PRIVACY_MIN_GROUP', 3),
];
