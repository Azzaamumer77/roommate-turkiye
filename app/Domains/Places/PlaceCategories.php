<?php

namespace App\Domains\Places;

/**
 * The only place that knows which OpenStreetMap tags make a "nearby place".
 * The extractor, the importer and the listing page all read this table; nothing
 * else (and no React component) contains an OSM tag condition.
 *
 * Order matters: the first matching category wins, so the specific chains and
 * stop types come before the general ones.
 *
 * Per category: group (page section), rules (any rule may match; within a rule
 * every tag must match), radius in metres, shown (results visible at first),
 * keep (results kept for "show more"), named (a place with no name is dropped).
 */
final class PlaceCategories
{
    /** Page sections, in the order they are shown. */
    public const GROUPS = ['attractions', 'transport', 'essentials', 'education', 'healthcare', 'shopping'];

    /** Tags that decide a category, and the only OSM keys kept from a place. */
    public const KEEP_KEYS = [
        'name', 'name:tr', 'name:en', 'name:ar', 'name:ru', 'name:es', 'name:ur',
        'brand', 'operator', 'network', 'wikidata',
        'shop', 'amenity', 'tourism', 'historic', 'leisure', 'railway', 'station',
        'subway', 'highway', 'public_transport', 'bus', 'light_rail', 'train', 'healthcare',
        'type', 'access',
    ];

    private const SHOPS = ['supermarket', 'convenience', 'grocery', 'greengrocer', 'variety_store', 'discount'];

    /**
     * @return array<string, array{group: string, rules: list<array<string, mixed>>, radius: int, shown: int, keep: int, named: bool}>
     */
    public static function all(): array
    {
        return [
            'supermarket_bim' => self::define('essentials', [['shop' => self::SHOPS, 'chain' => 'bim']], 1500, 1, 4),
            'supermarket_a101' => self::define('essentials', [['shop' => self::SHOPS, 'chain' => 'a101']], 1500, 1, 4),
            'supermarket_sok' => self::define('essentials', [['shop' => self::SHOPS, 'chain' => 'sok']], 1500, 1, 4),
            'supermarket' => self::define('essentials', [['shop' => ['supermarket', 'convenience', 'grocery', 'greengrocer']]], 1500, 2, 6),
            'post_office' => self::define('essentials', [['amenity' => 'post_office']], 1500, 0, 2),

            'metro' => self::define('transport', [['railway' => 'station', 'station' => 'subway'], ['railway' => 'station', 'subway' => 'yes'], ['public_transport' => 'station', 'subway' => 'yes']], 3000, 2, 5, false),
            'metrobus' => self::define('transport', [['highway' => 'bus_stop', 'name~' => '/metrob[uü]s/iu'], ['public_transport' => ['platform', 'station'], 'name~' => '/metrob[uü]s/iu']], 3000, 1, 3, false),
            'tram' => self::define('transport', [['railway' => 'tram_stop'], ['railway' => 'station', 'station' => 'tram']], 1500, 1, 4, false),
            'train_station' => self::define('transport', [['railway' => ['station', 'halt']]], 5000, 1, 3, false),
            'ferry' => self::define('transport', [['amenity' => 'ferry_terminal']], 3000, 1, 3, false),
            'bus_stop' => self::define('transport', [['highway' => 'bus_stop']], 600, 2, 6, false),

            'university' => self::define('education', [['amenity' => 'university']], 5000, 2, 5),
            'college' => self::define('education', [['amenity' => 'college']], 3000, 1, 3),
            'school' => self::define('education', [['amenity' => 'school']], 1000, 2, 5),
            'library' => self::define('education', [['amenity' => 'library']], 1500, 0, 2),

            'hospital' => self::define('healthcare', [['amenity' => 'hospital'], ['healthcare' => 'hospital']], 5000, 2, 4),
            'clinic' => self::define('healthcare', [['amenity' => 'clinic']], 1500, 1, 3),
            'pharmacy' => self::define('healthcare', [['amenity' => 'pharmacy']], 1000, 2, 5, false),

            'mall' => self::define('shopping', [['shop' => 'mall']], 5000, 2, 4),
            'park' => self::define('shopping', [['leisure' => 'park']], 1500, 2, 4),
            'gym' => self::define('shopping', [['leisure' => 'fitness_centre']], 1000, 1, 3),
            'restaurant' => self::define('shopping', [['amenity' => 'restaurant']], 500, 2, 5),
            'cafe' => self::define('shopping', [['amenity' => 'cafe']], 500, 2, 5),

            'attraction' => self::define('attractions', [
                ['tourism' => ['attraction', 'museum', 'viewpoint']],
                ['historic' => ['castle', 'fort', 'archaeological_site', 'monument']],
            ], 5000, 3, 6),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rules
     * @return array{group: string, rules: list<array<string, mixed>>, radius: int, shown: int, keep: int, named: bool}
     */
    private static function define(string $group, array $rules, int $radius, int $shown, int $keep, bool $named = true): array
    {
        return compact('group', 'rules', 'radius', 'shown', 'keep', 'named');
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function group(string $category): ?string
    {
        return self::all()[$category]['group'] ?? null;
    }

    /**
     * The category of a place, or null when it is not one we show.
     *
     * @param  array<string, string>  $tags
     */
    public static function classify(array $tags): ?string
    {
        $chain = self::chain($tags);

        foreach (self::all() as $key => $category) {
            foreach ($category['rules'] as $rule) {
                if (self::matches($rule, $tags, $chain)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /**
     * Cheap pre-filter for the extractor: could these tags possibly make a place?
     *
     * @param  array<string, string>  $tags
     */
    public static function interesting(array $tags): bool
    {
        return self::classify($tags) !== null;
    }

    /**
     * Whether a place without a name is still worth showing (a bus stop, say).
     * Stops and pharmacies fall back to the category label on the page.
     */
    public static function needsName(string $category): bool
    {
        return self::all()[$category]['named'] ?? true;
    }

    /**
     * BİM, A101 and ŞOK, recognised by brand or name. OpenStreetMap has no
     * fixed brand value for them, so this is a rule to be checked against the
     * real data, not a list of stores.
     *
     * @param  array<string, string>  $tags
     */
    public static function chain(array $tags): ?string
    {
        // The name is what visitors see, so it decides. Brand and operator are
        // only used when a place has no name, never against a different name.
        $keys = isset($tags['name']) && trim($tags['name']) !== '' ? ['name'] : ['brand', 'operator'];

        foreach ($keys as $key) {
            if (! isset($tags[$key])) {
                continue;
            }

            $text = self::plain($tags[$key]);

            if (preg_match('/^bim( |$)|^bim birlesik/', $text) === 1) {
                return 'bim';
            }

            if (preg_match('/^a ?101( |$)/', $text) === 1) {
                return 'a101';
            }

            if (preg_match('/^sok( |$)|^sok market/', $text) === 1) {
                return 'sok';
            }
        }

        return null;
    }

    /** Lower case, Turkish letters folded to ASCII, punctuation to spaces. */
    private static function plain(string $text): string
    {
        $text = strtr($text, ['İ' => 'i', 'I' => 'i', 'ı' => 'i', 'Ş' => 's', 'ş' => 's', 'Ğ' => 'g', 'ğ' => 'g', 'Ü' => 'u', 'ü' => 'u', 'Ö' => 'o', 'ö' => 'o', 'Ç' => 'c', 'ç' => 'c']);

        return trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($text)) ?? '');
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, string>  $tags
     */
    private static function matches(array $rule, array $tags, ?string $chain): bool
    {
        foreach ($rule as $key => $expected) {
            if ($key === 'chain') {
                if ($chain !== $expected) {
                    return false;
                }

                continue;
            }

            if (str_ends_with($key, '~')) {
                if (preg_match($expected, $tags[substr($key, 0, -1)] ?? '') !== 1) {
                    return false;
                }

                continue;
            }

            if (! isset($tags[$key]) || ! in_array($tags[$key], (array) $expected, true)) {
                return false;
            }
        }

        return true;
    }
}
