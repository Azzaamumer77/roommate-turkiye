<?php

namespace App\Domains\Places;

/**
 * How nearby places are put in order. No importance "score" is invented: the
 * order follows three written rules, so any result can be explained.
 *
 * 1. Tier. Every place has a tier. A curated landmark has the tier RoomMate's
 *    curators gave it (1 major, 2 notable, 3 locally known, see
 *    docs/LANDMARKS.md). An ordinary mapped place has the tier of its category
 *    (CATEGORY_TIERS): what a person looking for a home asks about first (a
 *    metro station, a university, a BİM) is tier 1, a bus stop or a café tier 3.
 * 2. Relevance radius. A place is "highlighted" only when it is within the
 *    radius of its tier (HIGHLIGHT_RADIUS). Beyond it a place may still be
 *    listed, but after every highlighted one and by distance alone, so a major
 *    place that is far away never outranks something that is actually near.
 * 3. Order of the highlighted ones: tier, then distance (at the rounding shown
 *    to visitors), then curated and verified before unverified, then a
 *    Wikidata id (a tie-break only: it is never proof of importance), then name.
 *
 * Only the first few highlighted places of a section (GROUP_LIMIT, and at most
 * the category's own limit) are shown at first; the rest wait behind "show more".
 *
 * @phpstan-type Item array{id: string|null, category: string, tier: int, metres: float, name: string|null, names: array<string, string>|null, verified: bool, wikidata: bool, shown: int, landmark: bool, inside: bool}
 */
final class NearbyRanking
{
    /** Highlight radius in metres for tier 1, 2 and 3. */
    public const HIGHLIGHT_RADIUS = [1 => 3000, 2 => 1500, 3 => 800];

    /** How far a curated landmark of each tier is still worth listing. */
    public const LANDMARK_RADIUS = [1 => 5000, 2 => 3000, 3 => 1500];

    /** Places shown at first in each section. */
    public const GROUP_LIMIT = ['attractions' => 5, 'transport' => 6, 'essentials' => 5, 'education' => 4, 'healthcare' => 4, 'shopping' => 5];

    public const CATEGORY_TIERS = [
        'supermarket_bim' => 1, 'supermarket_a101' => 1, 'supermarket_sok' => 1, 'supermarket' => 2, 'post_office' => 3,
        'metro' => 1, 'metrobus' => 1, 'train_station' => 1, 'tram' => 2, 'ferry' => 2, 'bus_stop' => 3,
        'university' => 1, 'college' => 2, 'school' => 3, 'library' => 3,
        'hospital' => 1, 'clinic' => 2, 'pharmacy' => 2,
        'mall' => 1, 'park' => 2, 'gym' => 3, 'restaurant' => 3, 'cafe' => 3,
        'attraction' => 3,
    ];

    public static function tier(string $category): int
    {
        return self::CATEGORY_TIERS[$category] ?? 3;
    }

    /** 50 m steps under a kilometre, 100 m steps above: the point itself is only approximate. */
    public static function round(float $metres): int
    {
        return $metres < 1000
            ? max(50, (int) (round($metres / 50) * 50))
            : (int) (round($metres / 100) * 100);
    }

    /**
     * @param  list<Item>  $items
     * @return list<array<string, mixed>>
     */
    public static function arrange(string $group, array $items): array
    {
        $keyed = array_map(function (array $item) {
            $item['rounded'] = $item['inside'] ? 0 : self::round($item['metres']);
            $item['near'] = $item['metres'] <= self::HIGHLIGHT_RADIUS[$item['tier']];

            return $item;
        }, $items);

        // Ascending key: highlighted first; among them tier, distance, verified, Wikidata, name.
        $key = fn (array $i) => [$i['near'] ? 0 : 1, $i['near'] ? $i['tier'] : 0, $i['rounded'], $i['verified'] ? 0 : 1, $i['wikidata'] ? 0 : 1, mb_strtolower((string) $i['name']), $i['category']];
        usort($keyed, fn (array $a, array $b) => $key($a) <=> $key($b));

        $limit = self::GROUP_LIMIT[$group] ?? 5;
        $total = 0;
        $perCategory = [];
        $out = [];

        foreach ($keyed as $item) {
            $perCategory[$item['category']] = ($perCategory[$item['category']] ?? 0) + 1;
            $primary = $item['near'] && $total < $limit && $perCategory[$item['category']] <= $item['shown'];
            $total += $primary ? 1 : 0;

            $out[] = array_filter([
                'id' => $item['id'],
                'category' => $item['category'],
                'name' => $item['name'],
                'names' => $item['names'],
                'distance' => $item['rounded'],
                'inside' => $item['inside'] ? true : null,
                'landmark' => $item['landmark'] ? true : null,
                'primary' => $primary,
            ], fn (mixed $value) => $value !== null);
        }

        return $out;
    }
}
