<?php

return [
    'disk' => 'media',

    'max_kilobytes' => (int) env('MEDIA_MAX_KILOBYTES', 8192),

    'max_per_property' => (int) env('MEDIA_MAX_PER_PROPERTY', 20),

    // Decoding needs about five bytes a pixel, so very large images are refused.
    'max_pixels' => 30_000_000,

    'min_side' => 300,

    'quality' => 82,

    // Longest side, in pixels, of each stored version.
    'variants' => ['large' => 1920, 'card' => 800, 'thumb' => 320],
];
