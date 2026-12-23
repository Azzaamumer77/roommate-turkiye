<?php

// Nearby places (docs/NEARBY_PLACES.md). Results are cached per public grid
// square, not per listing or visitor; a new dataset starts a fresh cache.
return [
    // How long a square's nearby places are kept, in seconds (default: 7 days).
    'cache_ttl' => (int) env('PLACES_CACHE_TTL', 604800),

    // How long the id of the active dataset is remembered, in seconds.
    'dataset_ttl' => (int) env('PLACES_DATASET_TTL', 300),

    // A CA certificate bundle for the Wikidata label check, when PHP has none of its own.
    'ca_bundle' => env('PLACES_CA_BUNDLE'),
];
