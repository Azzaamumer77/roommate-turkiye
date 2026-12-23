<?php

namespace App\Domains\Places;

use App\Domains\Places\Models\PlaceImport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Loads the places file made by {@see Osm\OsmExtractor} into the database.
 *
 * Every run is its own dataset. Places are only ever read from the dataset
 * marked active, and a run becomes active only after it has been validated, so
 * a failed or half-finished import changes nothing a visitor sees, and the
 * last good dataset is kept until its replacement is in place. One previous
 * dataset is kept as a way back; older ones are deleted.
 *
 * Repeated imports never duplicate places: within a dataset a place is unique
 * by OpenStreetMap type, id and category, so a place that appears twice in a
 * file, or moved or was renamed since the last import, is a single updated row
 * in the new dataset, and a place removed from OpenStreetMap is simply absent.
 */
final class PlaceImporter
{
    public const CACHE_KEY = 'places.dataset';

    private const LOCALES = ['tr', 'en', 'ar', 'ru', 'es', 'ur'];

    /** A new dataset smaller than this share of the active one is refused. */
    private const MIN_SHARE = 0.5;

    /** More than this share of unreadable lines fails the import. */
    private const MAX_BAD_SHARE = 0.01;

    /**
     * @param  callable(string): void|null  $progress
     */
    public function import(string $file, string $area, int $batch = 1000, bool $force = false, ?callable $progress = null): PlaceImport
    {
        $say = $progress ?? static fn (string $message) => null;
        $handle = fopen($file, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Cannot read {$file}");
        }

        $this->clearUnfinished();

        $meta = [];
        $first = fgets($handle);
        $decoded = $first === false ? null : json_decode($first, true);

        if (is_array($decoded) && isset($decoded['meta'])) {
            $meta = $decoded['meta'];
        } else {
            rewind($handle);
        }

        $import = PlaceImport::create([
            'area' => $area,
            'source_name' => $meta['source'] ?? basename($file),
            'source_timestamp' => $meta['osm_timestamp'] ?? null,
            'status' => PlaceImport::RUNNING,
            'started_at' => now(),
        ]);

        try {
            $stats = $this->load($handle, $import, $batch, $say);
            fclose($handle);
            $this->validate($import, $stats, $force);

            $bbox = $meta['bbox'] ?? null;
            $this->activate($import, $bbox, $stats);
            $this->discardOldDatasets();
        } catch (Throwable $error) {
            is_resource($handle) && fclose($handle);
            $import->forceFill(['status' => PlaceImport::FAILED, 'error' => mb_substr($error->getMessage(), 0, 2000), 'finished_at' => now()])->save();
            $this->deletePlaces($import->id);

            throw $error;
        }

        return $import->refresh();
    }

    /**
     * @param  resource  $handle
     * @param  callable(string): void  $say
     * @return array{lines: int, bad: int, skipped: int, imported: int, min: array{float, float}, max: array{float, float}, categories: array<string, int>}
     */
    private function load($handle, PlaceImport $import, int $batch, callable $say): array
    {
        $stats = ['lines' => 0, 'bad' => 0, 'skipped' => 0, 'imported' => 0, 'min' => [90.0, 180.0], 'max' => [-90.0, -180.0], 'categories' => []];
        $rows = [];

        while (($line = fgets($handle)) !== false) {
            $line = trim($line, "\x1E \t\r\n");

            if ($line === '') {
                continue;
            }

            $stats['lines']++;
            $item = json_decode($line, true);
            $row = is_array($item) ? $this->row($import->id, $item) : null;

            if ($row === null) {
                is_array($item) ? $stats['skipped']++ : $stats['bad']++;

                continue;
            }

            $rows["{$row['osm_type']}{$row['osm_id']}{$row['category']}"] = $row;
            $stats['imported']++;
            $stats['categories'][$row['category']] = ($stats['categories'][$row['category']] ?? 0) + 1;
            $stats['min'] = [min($stats['min'][0], $row['latitude']), min($stats['min'][1], $row['longitude'])];
            $stats['max'] = [max($stats['max'][0], $row['latitude']), max($stats['max'][1], $row['longitude'])];

            if (count($rows) >= $batch) {
                $this->insert($rows);
                $rows = [];
                $batch > $stats['imported'] % 20000 && $say("  {$stats['imported']} places");
            }
        }

        $this->insert($rows);

        return $stats;
    }

    /**
     * One database row from one line of the extract, or null if it is not a place we keep.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function row(int $import, array $item): ?array
    {
        $tags = $item['g'] ?? null;
        $type = $item['t'] ?? null;

        if (! is_array($tags) || ! in_array($type, ['n', 'w', 'r'], true) || ! isset($item['i'], $item['la'], $item['lo'])) {
            return null;
        }

        $lat = (float) $item['la'];
        $lon = (float) $item['lo'];

        if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
            return null;
        }

        $category = PlaceCategories::classify($tags);

        if ($category === null) {
            return null;
        }

        $name = $this->text($tags['name'] ?? null) ?? $this->text($tags['brand'] ?? null);

        // A restaurant with no name tells a visitor nothing; a bus stop still does.
        if ($name === null && PlaceCategories::needsName($category)) {
            return null;
        }

        $names = [];

        foreach (self::LOCALES as $locale) {
            $translated = $this->text($tags["name:{$locale}"] ?? null);

            if ($translated !== null && $translated !== $name) {
                $names[$locale] = $translated;
            }
        }

        $wikidata = $tags['wikidata'] ?? null;

        return [
            'import_id' => $import,
            'osm_type' => $type,
            'osm_id' => (int) $item['i'],
            'category' => $category,
            'name' => $name,
            'names' => $names === [] ? null : json_encode($names, JSON_UNESCAPED_UNICODE),
            'brand' => $this->text($tags['brand'] ?? null, 120),
            'wikidata' => is_string($wikidata) && preg_match('/^Q\d{1,12}$/', $wikidata) === 1 ? $wikidata : null,
            'latitude' => round($lat, 7),
            'longitude' => round($lon, 7),
        ];
    }

    private function text(mixed $value, int $limit = 255): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return $value === '' ? null : mb_substr($value, 0, $limit);
    }

    /** @param  array<string, array<string, mixed>>  $rows */
    private function insert(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $marks = [];
        $bindings = [];

        foreach ($rows as $row) {
            $marks[] = '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ST_GeomFromText(?, 4326))';
            array_push(
                $bindings,
                $row['import_id'], $row['osm_type'], $row['osm_id'], $row['category'], $row['name'], $row['names'],
                $row['brand'], $row['wikidata'], $row['latitude'], $row['longitude'],
                sprintf('POINT(%.7F %.7F)', $row['latitude'], $row['longitude']),
            );
        }

        DB::insert(
            'insert into places (import_id, osm_type, osm_id, category, name, names, brand, wikidata, latitude, longitude, location) values '
            .implode(', ', $marks)
            .' as new on duplicate key update name = new.name, names = new.names, brand = new.brand, wikidata = new.wikidata,'
            .' latitude = new.latitude, longitude = new.longitude, location = new.location',
            $bindings,
        );
    }

    /** @param  array<string, mixed>  $stats */
    private function validate(PlaceImport $import, array $stats, bool $force): void
    {
        if ($stats['imported'] === 0) {
            throw new RuntimeException('The file contained no usable places.');
        }

        if ($stats['lines'] > 0 && $stats['bad'] / $stats['lines'] > self::MAX_BAD_SHARE) {
            throw new RuntimeException("Too many unreadable lines ({$stats['bad']} of {$stats['lines']}).");
        }

        $count = DB::table('places')->where('import_id', $import->id)->count();
        $active = PlaceImport::active();

        if (! $force && $active !== null && $count < $active->places_count * self::MIN_SHARE) {
            throw new RuntimeException("The new dataset has {$count} places, fewer than half of the active one ({$active->places_count}). Use --force if that is intended.");
        }

        $import->places_count = $count;
    }

    /**
     * @param  array{float, float, float, float}|null  $bbox
     * @param  array<string, mixed>  $stats
     */
    private function activate(PlaceImport $import, ?array $bbox, array $stats): void
    {
        DB::transaction(function () use ($import, $bbox, $stats) {
            PlaceImport::query()->where('status', PlaceImport::ACTIVE)->update(['status' => PlaceImport::SUPERSEDED]);

            $import->forceFill([
                'status' => PlaceImport::ACTIVE,
                'places_count' => $import->places_count,
                'skipped_count' => $stats['skipped'] + $stats['bad'],
                'min_latitude' => $bbox[0] ?? $stats['min'][0],
                'min_longitude' => $bbox[1] ?? $stats['min'][1],
                'max_latitude' => $bbox[2] ?? $stats['max'][0],
                'max_longitude' => $bbox[3] ?? $stats['max'][1],
                'finished_at' => now(),
                'activated_at' => now(),
            ])->save();
        });

        // Nearby results are cached per dataset, so they start fresh from here.
        Cache::forget(self::CACHE_KEY);
    }

    /** Failed or interrupted runs leave nothing behind; the active dataset is untouched. */
    private function clearUnfinished(): void
    {
        foreach (PlaceImport::query()->whereIn('status', [PlaceImport::RUNNING, PlaceImport::FAILED])->get() as $old) {
            $this->deletePlaces($old->id);

            if ($old->status === PlaceImport::RUNNING) {
                $old->forceFill(['status' => PlaceImport::FAILED, 'error' => 'Interrupted before it finished.', 'finished_at' => now()])->save();
            }
        }
    }

    /** Keeps the active dataset and the one before it. */
    private function discardOldDatasets(): void
    {
        $keep = PlaceImport::query()->where('status', PlaceImport::SUPERSEDED)->latest('id')->limit(1)->pluck('id');

        foreach (PlaceImport::query()->where('status', PlaceImport::SUPERSEDED)->whereNotIn('id', $keep)->get() as $old) {
            $this->deletePlaces($old->id);
        }
    }

    private function deletePlaces(int $import): void
    {
        do {
            $deleted = DB::table('places')->where('import_id', $import)->limit(5000)->delete();
        } while ($deleted > 0);
    }
}
