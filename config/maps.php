<?php

// Which map is drawn. Nothing is set here on purpose: each environment names its
// provider, and with none set the site works without maps. See docs/MAPS.md.
return [
    // A MapLibre style document (vector maps).
    'style_url' => env('MAP_STYLE_URL'),

    // Or a raster tile address such as https://host/{z}/{x}/{y}.png. Used when no style is set.
    'tile_url' => env('MAP_TILE_URL'),

    // Extra credit the provider requires. OpenStreetMap is always credited.
    'attribution' => env('MAP_ATTRIBUTION'),

    // The university positions have only passed automated checks (docs/UNIVERSITY_COORDINATES.md).
    'university_distances' => (bool) env('MAP_UNIVERSITY_DISTANCES', true),
];
