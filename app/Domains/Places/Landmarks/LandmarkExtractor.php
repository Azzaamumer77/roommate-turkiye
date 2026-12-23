<?php

namespace App\Domains\Places\Landmarks;

use App\Domains\Places\Osm\PbfReader;
use RuntimeException;

/**
 * Reads the candidates for the curated landmarks out of an .osm.pbf file, with
 * their real geometry: a point for a node, a line for a street or bridge, an
 * area for a square or campus (relations are joined into rings).
 *
 * Output is one JSON object per line:
 *   {"t":"w","i":123,"g":{tags},"p":[{"k":"area","c":[[lat,lng],...]}]}
 * after a first {"meta":{...}} line. Only objects that carry one of the
 * curated names, or a Wikidata id on a notable kind of place, are written.
 *
 * Passes (as for the place extractor): 1 tags of all objects, 2 node lists of
 * relation parts, 3 node positions.
 */
final class LandmarkExtractor
{
    private const PACK = 4_000_000_000;

    /** Largest number of vertices kept for one part; shapes are simplified until they fit. */
    private const MAX_VERTICES = 300;

    public const KEYS = [
        'name', 'name:tr', 'name:en', 'name:ar', 'name:ru', 'name:es', 'name:ur',
        'official_name', 'alt_name', 'int_name', 'short_name', 'loc_name', 'old_name',
        'wikidata', 'tourism', 'historic', 'amenity', 'shop', 'leisure', 'railway', 'station', 'subway',
        'public_transport', 'highway', 'place', 'man_made', 'building', 'boundary', 'admin_level',
        'type', 'bridge', 'area', 'ferry',
    ];

    /**
     * @param  callable(string): void|null  $progress
     * @return array{written: int, nodes: int, ways: int, relations: int, timestamp: int|null}
     */
    public function extract(string $pbf, string $output, LandmarkSpec $spec, ?callable $progress = null): array
    {
        $say = $progress ?? static fn (string $message) => null;
        $reader = new PbfReader($pbf, self::KEYS);
        $header = $reader->header();
        $within = $spec->within();
        $temporary = $output.'.part';
        $out = fopen($temporary, 'wb');

        if ($out === false) {
            throw new RuntimeException("Cannot write {$temporary}");
        }

        try {
            fwrite($out, json_encode(['meta' => [
                'source' => basename($pbf),
                'osm_timestamp' => $header['timestamp'] === null ? null : gmdate('c', $header['timestamp']),
                'area' => $spec->area(),
                'extracted_at' => gmdate('c'),
            ]], JSON_UNESCAPED_UNICODE)."\n");

            $counts = ['nodes' => 0, 'ways' => 0, 'relations' => 0];
            $ways = $relations = $memberWays = [];
            $firstWay = null;
            $started = microtime(true);
            $say('Pass 1: nodes, ways and relations');

            foreach ($reader->blocks() as [$offset, $type, $data]) {
                if ($type !== 'OSMData') {
                    continue;
                }

                $block = $reader->block($data);

                foreach ($reader->nodes($block) as [$id, $lat, $lng, $tags]) {
                    if ($spec->candidate($tags) && self::inside($within, $lat, $lng)) {
                        self::write($out, 'n', $id, $tags, [['k' => 'point', 'c' => [[round($lat, 6), round($lng, 6)]]]]);
                        $counts['nodes']++;
                    }
                }

                if ($block['ways'] !== [] || $block['relations'] !== []) {
                    $firstWay ??= $offset;
                }

                foreach ($reader->ways($block) as [$id, $tags, $refs]) {
                    if ($tags !== [] && $spec->candidate($tags)) {
                        $ways[$id] = [$tags, $refs];
                    }
                }

                foreach ($reader->relations($block) as [$id, $tags, $members]) {
                    if (! in_array($tags['type'] ?? '', ['multipolygon', 'boundary'], true) || ! $spec->candidate($tags)) {
                        continue;
                    }

                    $parts = [];

                    foreach ($members as [$memberType, $memberId, $role]) {
                        if ($memberType === 1 && ($role === 'outer' || $role === '')) {
                            $parts[] = $memberId;
                            $memberWays[$memberId] = true;
                        }
                    }

                    if ($parts !== []) {
                        $relations[$id] = [$tags, $parts];
                    }
                }

                unset($block, $data);
            }

            $say(sprintf('  done in %.0f s: %d candidate nodes, %d candidate ways, %d candidate relations', microtime(true) - $started, $counts['nodes'], count($ways), count($relations)));

            $partRefs = [];
            $missing = array_diff_key($memberWays, $ways);

            if ($missing !== [] && $firstWay !== null) {
                $say(sprintf('Pass 2: node lists of %d relation parts', count($missing)));

                foreach ($reader->blocks($firstWay) as [, $type, $data]) {
                    if ($type !== 'OSMData') {
                        continue;
                    }

                    $block = $reader->block($data);

                    foreach ($reader->ways($block, $missing) as [$id, , $refs]) {
                        $partRefs[$id] = $refs;
                    }

                    if ($block['ways'] === [] && $block['relations'] !== []) {
                        break;
                    }

                    unset($block, $data);
                }
            }

            $need = [];

            foreach ([...array_column($ways, 1), ...$partRefs] as $refs) {
                foreach ($refs as $node) {
                    $need[$node] = true;
                }
            }

            $coords = [];

            if ($need !== [] && $firstWay !== null) {
                $say(sprintf('Pass 3: positions of %d nodes', count($need)));

                foreach ($reader->blocks() as [$offset, $type, $data]) {
                    if ($offset >= $firstWay) {
                        break;
                    }

                    if ($type !== 'OSMData') {
                        continue;
                    }

                    foreach ($reader->nodes($reader->block($data), $need) as [$id, $lat, $lng]) {
                        $coords[$id] = (int) round(($lat + 90) * 1e7) * self::PACK + (int) round(($lng + 180) * 1e7);
                    }

                    unset($data);
                }
            }

            unset($need);

            foreach ($ways as $id => [$tags, $refs]) {
                $part = self::wayPart($tags, $refs, $coords);

                if ($part !== null && self::insideParts($within, [$part])) {
                    self::write($out, 'w', $id, $tags, [self::fit($part)]);
                    $counts['ways']++;
                }
            }

            foreach ($relations as $id => [$tags, $members]) {
                $lists = array_map(fn (int $way) => $ways[$way][1] ?? $partRefs[$way] ?? [], $members);
                $assembled = Geometry::assemble($lists);
                $parts = [];

                foreach ($assembled['rings'] as $ring) {
                    $parts[] = ['k' => 'area', 'c' => self::points($ring, $coords)];
                }

                foreach ($assembled['open'] as $chain) {
                    $parts[] = ['k' => 'line', 'c' => self::points($chain, $coords)];
                }

                $parts = array_values(array_filter($parts, fn (array $p) => count($p['c']) >= 2));

                if ($parts !== [] && self::insideParts($within, $parts)) {
                    self::write($out, 'r', $id, $tags, array_map(self::fit(...), $parts));
                    $counts['relations']++;
                }
            }
        } catch (\Throwable $error) {
            fclose($out);
            @unlink($temporary);

            throw $error;
        }

        fclose($out);
        rename($temporary, $output);

        return [...$counts, 'written' => $counts['nodes'] + $counts['ways'] + $counts['relations'], 'timestamp' => $header['timestamp']];
    }

    /**
     * @param  array<string, string>  $tags
     * @param  list<int>  $refs
     * @param  array<int, int>  $coords
     * @return array{k: string, c: list<array{float, float}>}|null
     */
    private static function wayPart(array $tags, array $refs, array $coords): ?array
    {
        $points = self::points($refs, $coords);

        if (count($points) < 2) {
            return null;
        }

        $closed = count($refs) >= 4 && $refs[0] === $refs[count($refs) - 1];
        $linear = isset($tags['highway']) && ($tags['area'] ?? '') !== 'yes' || isset($tags['railway']) || ($tags['man_made'] ?? '') === 'bridge' || isset($tags['bridge']);

        return ['k' => $closed && ! $linear ? 'area' : 'line', 'c' => $points];
    }

    /**
     * @param  list<int>  $refs
     * @param  array<int, int>  $coords
     * @return list<array{float, float}>
     */
    private static function points(array $refs, array $coords): array
    {
        $points = [];

        foreach ($refs as $node) {
            if (isset($coords[$node])) {
                $points[] = [round(intdiv($coords[$node], self::PACK) / 1e7 - 90, 6), round($coords[$node] % self::PACK / 1e7 - 180, 6)];
            }
        }

        return $points;
    }

    /**
     * Fewer vertices (within a few metres of the real shape) so the file and the table stay small.
     *
     * @param  array{k: string, c: list<array{float, float}>}  $part
     * @return array{k: string, c: list<array{float, float}>}
     */
    private static function fit(array $part): array
    {
        $tolerance = 3.0;
        $points = $part['c'];

        while (count($points) > self::MAX_VERTICES && $tolerance < 200) {
            $points = Geometry::simplify($part['c'], $tolerance *= 2);
        }

        return ['k' => $part['k'], 'c' => count($points) > 2 ? Geometry::simplify($points, 3.0) : $points];
    }

    /**
     * @param  array{float, float, float, float}  $box
     * @param  list<array{k: string, c: list<array{float, float}>}>  $parts
     */
    private static function insideParts(array $box, array $parts): bool
    {
        foreach ($parts as $part) {
            foreach ($part['c'] as [$lat, $lng]) {
                if (self::inside($box, $lat, $lng)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @param  array{float, float, float, float}  $box */
    private static function inside(array $box, float $lat, float $lng): bool
    {
        return $lat >= $box[0] && $lat <= $box[2] && $lng >= $box[1] && $lng <= $box[3];
    }

    /**
     * @param  resource  $out
     * @param  array<string, string>  $tags
     * @param  list<array{k: string, c: list<array{float, float}>}>  $parts
     */
    private static function write($out, string $type, int $id, array $tags, array $parts): void
    {
        fwrite($out, json_encode(['t' => $type, 'i' => $id, 'g' => $tags, 'p' => $parts], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
    }
}
