<?php

namespace App\Domains\Places\Osm;

use App\Domains\Places\PlaceCategories;
use App\Domains\Places\PlaceImporter;
use RuntimeException;

/**
 * Turns an OpenStreetMap .osm.pbf file into a small file of places, one JSON
 * object per line, which {@see PlaceImporter} then loads.
 *
 * Nodes carry their own position. A way or relation (a mall, a park, a campus)
 * has none, so its position is the centre of the box around its nodes. That
 * needs the nodes of ways read in a later pass; only the ids and positions
 * that are actually needed are kept in memory, never the whole file.
 *
 * Passes over the file:
 *  1. tagged nodes are written out; matching ways and relations are remembered;
 *  2. the node lists of ways that only appear as relation members are read;
 *  3. the positions of the nodes those ways use are read.
 */
final class OsmExtractor
{
    private const PACK = 4_000_000_000;

    /**
     * @param  array{float, float, float, float}|null  $bbox  min latitude, min longitude, max latitude, max longitude
     * @param  callable(string): void|null  $progress
     * @return array{nodes: int, ways: int, relations: int, written: int, timestamp: int|null}
     */
    public function extract(string $pbf, string $output, ?array $bbox = null, ?callable $progress = null): array
    {
        $say = $progress ?? static fn (string $message) => null;
        $reader = new PbfReader($pbf);
        $header = $reader->header();
        $temporary = $output.'.part';
        $out = fopen($temporary, 'wb');

        if ($out === false) {
            throw new RuntimeException("Cannot write {$temporary}");
        }

        try {
            fwrite($out, json_encode([
                'meta' => [
                    'source' => basename($pbf),
                    'osm_timestamp' => $header['timestamp'] === null ? null : gmdate('c', $header['timestamp']),
                    'bbox' => $bbox,
                    'extracted_at' => gmdate('c'),
                ],
            ], JSON_UNESCAPED_UNICODE)."\n");

            $written = 0;
            $ways = [];
            $relations = [];
            $memberWays = [];
            $firstWay = null;
            $counts = ['nodes' => 0, 'ways' => 0, 'relations' => 0];

            $say('Pass 1: nodes, ways and relations');
            $started = microtime(true);

            foreach ($reader->blocks() as [$offset, $type, $data]) {
                if ($type !== 'OSMData') {
                    continue;
                }

                $block = $reader->block($data);

                foreach ($reader->nodes($block) as [$id, $lat, $lon, $tags]) {
                    if (PlaceCategories::interesting($tags) && self::inside($bbox, $lat, $lon)) {
                        $written += self::write($out, 'n', $id, $lat, $lon, $tags);
                        $counts['nodes']++;
                    }
                }

                if ($block['ways'] !== [] || $block['relations'] !== []) {
                    $firstWay ??= $offset;
                }

                foreach ($reader->ways($block) as [$id, $tags, $refs]) {
                    if ($tags !== [] && PlaceCategories::interesting($tags)) {
                        $ways[$id] = [$tags, $refs];
                    }
                }

                foreach ($reader->relations($block) as [$id, $tags, $members]) {
                    if (($tags['type'] ?? '') !== 'multipolygon' || ! PlaceCategories::interesting($tags)) {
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

            $say(sprintf('  done in %.0f s: %d tagged nodes, %d candidate ways, %d candidate relations', microtime(true) - $started, $counts['nodes'], count($ways), count($relations)));

            // Pass 2: ways that exist only as parts of a relation.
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

            // Pass 3: the positions of every node those ways use.
            $need = [];

            foreach ($ways as [, $refs]) {
                foreach ($refs as $node) {
                    $need[$node] = true;
                }
            }

            foreach ($partRefs as $refs) {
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

                    foreach ($reader->nodes($reader->block($data), $need) as [$id, $lat, $lon]) {
                        $coords[$id] = (int) round(($lat + 90) * 1e7) * self::PACK + (int) round(($lon + 180) * 1e7);
                    }

                    unset($data);
                }
            }

            unset($need);

            foreach ($ways as $id => [$tags, $refs]) {
                $centre = self::centre([$refs], $coords);

                if ($centre !== null && self::inside($bbox, $centre[0], $centre[1])) {
                    $written += self::write($out, 'w', $id, $centre[0], $centre[1], $tags);
                    $counts['ways']++;
                }
            }

            foreach ($relations as $id => [$tags, $parts]) {
                $lists = array_map(fn (int $way) => $ways[$way][1] ?? $partRefs[$way] ?? [], $parts);
                $centre = self::centre($lists, $coords);

                if ($centre !== null && self::inside($bbox, $centre[0], $centre[1])) {
                    $written += self::write($out, 'r', $id, $centre[0], $centre[1], $tags);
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

        return [...$counts, 'written' => $written, 'timestamp' => $header['timestamp']];
    }

    /**
     * @param  array{float, float, float, float}|null  $bbox
     */
    private static function inside(?array $bbox, float $lat, float $lon): bool
    {
        return $bbox === null
            || ($lat >= $bbox[0] && $lat <= $bbox[2] && $lon >= $bbox[1] && $lon <= $bbox[3]);
    }

    /**
     * @param  list<list<int>>  $lists
     * @param  array<int, int>  $coords
     * @return array{float, float}|null
     */
    private static function centre(array $lists, array $coords): ?array
    {
        $minLat = $minLon = PHP_INT_MAX;
        $maxLat = $maxLon = PHP_INT_MIN;

        foreach ($lists as $refs) {
            foreach ($refs as $node) {
                if (! isset($coords[$node])) {
                    continue;
                }

                $lat = intdiv($coords[$node], self::PACK);
                $lon = $coords[$node] % self::PACK;
                $minLat = min($minLat, $lat);
                $maxLat = max($maxLat, $lat);
                $minLon = min($minLon, $lon);
                $maxLon = max($maxLon, $lon);
            }
        }

        if ($minLat === PHP_INT_MAX) {
            return null;
        }

        return [round((($minLat + $maxLat) / 2) / 1e7 - 90, 7), round((($minLon + $maxLon) / 2) / 1e7 - 180, 7)];
    }

    /**
     * @param  resource  $out
     * @param  array<string, string>  $tags
     */
    private static function write($out, string $type, int $id, float $lat, float $lon, array $tags): int
    {
        fwrite($out, json_encode(['t' => $type, 'i' => $id, 'la' => round($lat, 7), 'lo' => round($lon, 7), 'g' => $tags], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");

        return 1;
    }
}
