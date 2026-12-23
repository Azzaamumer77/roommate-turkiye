<?php

namespace App\Domains\Places\Landmarks;

use App\Domains\Places\Models\Landmark;
use App\Domains\Property\NearbyUniversities;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Turns the candidates read from OpenStreetMap into verified landmarks.
 *
 * For each curated entry it finds the OpenStreetMap objects that really carry
 * that name and the right kind of tags, inside the area where the place can be,
 * keeps their real geometry, and records where the data came from and when it
 * was checked. An entry with no match is reported and not stored. A square, a
 * street or a district found only as a single point is not stored either: a
 * distance to an arbitrary centre would mislead.
 *
 * @phpstan-type Part array{k: string, c: list<array{float, float}>}
 * @phpstan-type Candidate array{t: string, i: int, g: array<string, string>, p: list<Part>, ref: string, centre: array{float, float}}
 */
final class LandmarkBuilder
{
    private const LANGUAGES = ['tr', 'en', 'ar', 'ru', 'es', 'ur'];

    /**
     * @param  callable(string): void|null  $progress
     * @return array{matched: list<array<string, mixed>>, missing: list<string>, point_only: list<string>, conflicts: list<string>, source: string|null}
     */
    public function build(string $candidates, LandmarkSpec $spec, bool $withWikidata = false, ?callable $progress = null): array
    {
        $say = $progress ?? static fn (string $message) => null;
        ['meta' => $meta, 'objects' => $objects] = $this->read($candidates);

        if ($meta === null) {
            throw new RuntimeException('The candidate file has no header line; extract it again.');
        }

        $source = ($meta['source'] ?? 'osm').($meta['osm_timestamp'] ? '@'.substr($meta['osm_timestamp'], 0, 10) : '');
        $report = ['matched' => [], 'missing' => [], 'point_only' => [], 'conflicts' => [], 'source' => $source];
        $rows = [];

        foreach ($spec->entries() as $entry) {
            $found = array_values(array_filter($objects, fn (array $o) => $spec->matches($entry, $o['g'], $o['centre'][0], $o['centre'][1])));

            if (in_array($entry['kind'], LandmarkSpec::NEEDS_SHAPE, true)) {
                $shaped = array_values(array_filter($found, fn (array $o) => self::hasShape($o['p'])));

                if ($found !== [] && $shaped === []) {
                    $report['point_only'][] = $entry['slug'];

                    continue;
                }

                $found = $shaped;
            }

            if ($found === []) {
                $report['missing'][] = $entry['slug'];

                continue;
            }

            // The object that carries the landmark's own name (its title) leads; faculties, campuses and
            // look-alikes only add parts. Without such an object the title is used and nothing else is borrowed.
            $own = array_map(Names::fold(...), array_values(array_filter([$entry['title'] ?? null, ...($entry['names'] ?? [])])));
            $seed = self::seed($found, $own);
            $isOwn = in_array(Names::fold($seed['g']['name'] ?? ''), $own, true) || $own === [];
            $kept = array_values(array_filter($found, fn (array $o) => $o['ref'] === $seed['ref']
                || NearbyUniversities::km($seed['centre'][0], $seed['centre'][1], $o['centre'][0], $o['centre'][1]) * 1000 <= $spec->span($entry)));

            $wikidata = array_values(array_unique(array_filter(array_map(fn (array $o) => $o['g']['wikidata'] ?? null, $kept))));

            if ($isOwn && count($wikidata) > 1 && ! isset($entry['wikidata'])) {
                $report['conflicts'][] = $entry['slug'].': '.implode(', ', $wikidata);
            }

            $parts = array_merge(...array_map(fn (array $o) => $o['p'], $kept));
            $kinds = array_values(array_unique(array_column($parts, 'k')));
            $names = [];

            // Translations only come from objects that are the landmark itself, never from a faculty or a campus.
            foreach (array_filter([$seed, ...$kept], fn (array $o) => $isOwn && ($own === [] || in_array(Names::fold($o['g']['name'] ?? ''), $own, true))) as $o) {
                foreach (self::LANGUAGES as $language) {
                    if (isset($o['g']["name:{$language}"])) {
                        $names[$language] ??= $o['g']["name:{$language}"];
                    }
                }
            }

            $rows[] = [
                'slug' => $entry['slug'], 'kind' => $entry['kind'], 'place_group' => $entry['group'], 'tier' => $entry['tier'],
                'name' => mb_substr($isOwn ? ($seed['g']['name'] ?? Names::all($seed['g'])[0]) : ($entry['title'] ?? $seed['g']['name']), 0, 160),
                'names' => $names === [] ? null : json_encode($names, JSON_UNESCAPED_UNICODE),
                'wikidata' => $isOwn ? ($seed['g']['wikidata'] ?? ($wikidata[0] ?? null)) : null,
                'osm_refs' => json_encode(array_column($kept, 'ref')),
                'geometry_kind' => count($kinds) === 1 ? $kinds[0] : 'mixed',
                'parts' => json_encode($parts),
                'wkt' => Geometry::wkt($parts),
                'source' => $source, 'source_timestamp' => ($meta['osm_timestamp'] ?? null) ? date('Y-m-d H:i:s', strtotime($meta['osm_timestamp'])) : null,
                'note' => $entry['note'] ?? null,
            ];

            $report['matched'][] = [
                'slug' => $entry['slug'], 'name' => $rows[array_key_last($rows)]['name'], 'refs' => count($kept),
                'geometry' => $rows[array_key_last($rows)]['geometry_kind'], 'wikidata' => $rows[array_key_last($rows)]['wikidata'],
            ];
        }

        $this->store($rows);
        $say(sprintf('Stored %d landmarks.', count($rows)));

        if ($withWikidata) {
            $this->wikidata($say);
        }

        Landmark::touchVersion();

        return $report;
    }

    /**
     * Upsert, so a rebuild updates entries in place and never duplicates them.
     * An entry that no longer matches keeps its last verified data (and its old
     * verification date) until someone decides what to do with it.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function store(array $rows): void
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                if ($row['wkt'] === null) {
                    continue;
                }

                $now = now();
                DB::statement(
                    'insert into landmarks (slug, kind, place_group, tier, name, names, wikidata, osm_refs, geometry_kind, parts, shape, source, source_timestamp, verified_at, note, created_at, updated_at)
                     values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ST_GeomFromText(?, 4326), ?, ?, ?, ?, ?, ?)
                     on duplicate key update kind = values(kind), place_group = values(place_group), tier = values(tier), name = values(name), names = values(names),
                       wikidata = values(wikidata), osm_refs = values(osm_refs), geometry_kind = values(geometry_kind), parts = values(parts), shape = values(shape),
                       source = values(source), source_timestamp = values(source_timestamp), verified_at = values(verified_at), note = values(note), updated_at = values(updated_at)',
                    [$row['slug'], $row['kind'], $row['place_group'], $row['tier'], $row['name'], $row['names'], $row['wikidata'], $row['osm_refs'], $row['geometry_kind'], $row['parts'], $row['wkt'],
                        $row['source'], $row['source_timestamp'], $now, $row['note'], $now, $now],
                );
            }
        });
    }

    /**
     * One request per 50 ids to the public Wikidata API; only the ids are sent.
     * The labels fill in translations OpenStreetMap lacks and let a person
     * compare them with the OSM name. Wikidata is a cross-check, never a reason
     * to include or rank a place.
     *
     * @param  callable(string): void  $say
     */
    private function wikidata(callable $say): void
    {
        $landmarks = Landmark::query()->whereNotNull('wikidata')->get();

        foreach ($landmarks->chunk(50) as $chunk) {
            try {
                // Certificates are always verified; a bundle can be named when PHP has none (PLACES_CA_BUNDLE).
                $response = Http::withUserAgent('RoommateLandmarkBuilder/1.0')->withOptions(['verify' => config('places.ca_bundle') ?: true])->timeout(30)->get('https://www.wikidata.org/w/api.php', [
                    'action' => 'wbgetentities', 'ids' => $chunk->pluck('wikidata')->implode('|'),
                    'props' => 'labels', 'languages' => implode('|', self::LANGUAGES), 'format' => 'json',
                ]);
            } catch (ConnectionException $error) {
                $say('Wikidata could not be reached ('.mb_substr($error->getMessage(), 0, 120).'); labels left as they were.');

                return;
            }

            if (! $response->successful()) {
                $say('Wikidata request failed ('.$response->status().'); labels left as they were.');

                continue;
            }

            foreach ($chunk as $landmark) {
                $entity = $response->json("entities.{$landmark->wikidata}");
                $labels = [];

                foreach ($entity['labels'] ?? [] as $language => $label) {
                    $labels[$language] = $label['value'];
                }

                $landmark->update(['wikidata_labels' => $labels === [] ? null : $labels, 'wikidata_checked_at' => now()]);
            }
        }

        $say('Wikidata labels checked for '.$landmarks->count().' landmarks.');
    }

    /**
     * The object the others are compared with: the one named exactly as the
     * landmark, then one with a Wikidata id, then an
     * area over a line over a point, then the best-translated.
     *
     * @param  list<Candidate>  $objects
     * @param  list<string>  $own  folded names that are the landmark's own
     * @return Candidate
     */
    private static function seed(array $objects, array $own = []): array
    {
        usort($objects, function (array $a, array $b) use ($own) {
            $rank = fn (array $o) => [
                in_array(Names::fold($o['g']['name'] ?? ''), $own, true) ? 0 : 1,
                isset($o['g']['wikidata']) ? 0 : 1,
                self::has($o['p'], 'area') ? 0 : (self::has($o['p'], 'line') ? 1 : 2),
                -self::translations($o['g']),
            ];

            return $rank($a) <=> $rank($b);
        });

        return $objects[0];
    }

    /** @param  list<Part>  $parts */
    private static function hasShape(array $parts): bool
    {
        foreach ($parts as $part) {
            if ($part['k'] !== 'point') {
                return true;
            }
        }

        return false;
    }

    /** @param  list<Part>  $parts */
    private static function has(array $parts, string $kind): bool
    {
        foreach ($parts as $part) {
            if ($part['k'] === $kind) {
                return true;
            }
        }

        return false;
    }

    /**
     * How many translated names (name:xx) an object has.
     *
     * @param  array<string, string>  $tags
     */
    private static function translations(array $tags): int
    {
        $count = 0;

        foreach ($tags as $key => $_) {
            $count += str_starts_with((string) $key, 'name:') ? 1 : 0;
        }

        return $count;
    }

    /**
     * @return array{meta: array<string, mixed>|null, objects: list<Candidate>}
     */
    private function read(string $candidates): array
    {
        $handle = fopen($candidates, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Cannot read {$candidates}");
        }

        $meta = null;
        $objects = [];

        while (($line = fgets($handle)) !== false) {
            $row = json_decode($line, true);

            if (! is_array($row)) {
                continue;
            }

            if (isset($row['meta']) && is_array($row['meta'])) {
                $meta = $row['meta'];

                continue;
            }

            if (! isset($row['t'], $row['i'], $row['g'], $row['p']) || ! is_array($row['g']) || ! is_array($row['p'])) {
                continue;
            }

            $parts = array_values($row['p']);
            $centre = self::centre($parts);

            if ($centre !== null) {
                $objects[] = ['t' => (string) $row['t'], 'i' => (int) $row['i'], 'g' => $row['g'], 'p' => $parts, 'ref' => $row['t'].$row['i'], 'centre' => $centre];
            }
        }

        fclose($handle);

        return ['meta' => $meta, 'objects' => $objects];
    }

    /**
     * The middle of the box around an object, only used to decide where it is
     * (inside the allowed area, near its siblings), never as a distance origin.
     *
     * @param  list<Part>  $parts
     * @return array{float, float}|null
     */
    private static function centre(array $parts): ?array
    {
        $lats = $lngs = [];

        foreach ($parts as $part) {
            foreach ($part['c'] as [$lat, $lng]) {
                $lats[] = $lat;
                $lngs[] = $lng;
            }
        }

        return $lats === [] ? null : [(min($lats) + max($lats)) / 2, (min($lngs) + max($lngs)) / 2];
    }
}
