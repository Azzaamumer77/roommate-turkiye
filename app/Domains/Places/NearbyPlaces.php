<?php

namespace App\Domains\Places;

use App\Domains\Places\Landmarks\Geometry;
use App\Domains\Places\Landmarks\Names;
use App\Domains\Places\Models\Landmark;
use App\Domains\Places\Models\Place;
use App\Domains\Places\Models\PlaceImport;
use App\Domains\Property\Models\Property;
use App\Domains\Property\NearbyUniversities;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * What is near a home, from mapped OpenStreetMap places.
 *
 * Privacy: the search starts from the property's public point (the centre of its
 * grid square) and from nothing else. The private pin is never read here. The
 * answer is therefore the same for every listing in a square, and it is cached
 * by square, not by listing or visitor.
 *
 * Distances are straight lines from that public point, rounded, and are never
 * called walking distances.
 *
 * @phpstan-import-type Item from NearbyRanking
 */
final class NearbyPlaces
{
    /**
     * @return array{status: 'ok'|'no_location'|'unavailable', groups: list<array<string, mixed>>, as_of: string|null}
     */
    public function forProperty(Property $property): array
    {
        $lat = $property->public_latitude;
        $lng = $property->public_longitude;

        if ($lat === null || $lng === null) {
            return ['status' => 'no_location', 'groups' => [], 'as_of' => null];
        }

        $lat = (float) $lat;
        $lng = (float) $lng;
        $dataset = $this->dataset();

        if ($dataset === null || ! $this->covers($dataset, $lat, $lng)) {
            return ['status' => 'unavailable', 'groups' => [], 'as_of' => null];
        }

        // The curated landmarks are part of the key, so editing them refreshes every square.
        $key = sprintf('nearby:%d:%s:%.5f:%.5f', $dataset['id'], md5(Landmark::version()), $lat, $lng);
        $groups = Cache::get($key);

        if ($groups === null) {
            try {
                // One visitor computes a cold square; the others wait for it.
                $groups = Cache::lock($key.':lock', 20)->block(6, function () use ($key, $dataset, $lat, $lng) {
                    return Cache::get($key) ?? tap($this->compute($dataset['id'], $lat, $lng), fn (array $found) => Cache::put($key, $found, config('places.cache_ttl')));
                });
            } catch (LockTimeoutException) {
                $groups = $this->compute($dataset['id'], $lat, $lng);
            }
        }

        return ['status' => 'ok', 'groups' => $groups, 'as_of' => $dataset['as_of']];
    }

    /**
     * @return array{id: int, as_of: string|null, min_lat: float, max_lat: float, min_lng: float, max_lng: float}|null
     */
    private function dataset(): ?array
    {
        $dataset = Cache::remember(PlaceImporter::CACHE_KEY, config('places.dataset_ttl'), function () {
            $import = PlaceImport::active();

            return $import === null ? ['id' => null] : [
                'id' => $import->id,
                'as_of' => ($import->source_timestamp ?? $import->finished_at)?->toDateString(),
                'min_lat' => $import->min_latitude, 'max_lat' => $import->max_latitude,
                'min_lng' => $import->min_longitude, 'max_lng' => $import->max_longitude,
            ];
        });

        return $dataset['id'] === null ? null : $dataset;
    }

    /** @param  array<string, mixed>  $dataset */
    private function covers(array $dataset, float $lat, float $lng): bool
    {
        return $lat >= $dataset['min_lat'] && $lat <= $dataset['max_lat']
            && $lng >= $dataset['min_lng'] && $lng <= $dataset['max_lng'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function compute(int $import, float $lat, float $lng): array
    {
        $categories = PlaceCategories::all();
        $landmarks = $this->landmarks($lat, $lng);
        $same = $this->sameAs($landmarks);
        $found = [];

        // One spatial query per radius, each on the index.
        foreach (collect($categories)->groupBy('radius') as $radius => $_) {
            $keys = array_keys(array_filter($categories, fn (array $c) => $c['radius'] === (int) $radius));

            $places = Place::query()
                ->where('import_id', $import)
                ->whereIn('category', $keys)
                ->whereRaw('MBRContains(ST_GeomFromText(?, 4326), location)', [$this->box($lat, $lng, (int) $radius)])
                ->get(['category', 'name', 'names', 'latitude', 'longitude', 'osm_type', 'osm_id', 'wikidata']);

            foreach ($places as $place) {
                $metres = NearbyUniversities::km($lat, $lng, $place->latitude, $place->longitude) * 1000;

                // A landmark that is the same object is shown as the landmark, once.
                if ($metres <= $radius && ! $this->isLandmark($place, $same)) {
                    $found[$place->category][] = ['place' => $place, 'metres' => $metres];
                }
            }
        }

        $groups = [];

        foreach (PlaceCategories::GROUPS as $group) {
            $items = [];

            foreach ($categories as $key => $category) {
                if ($category['group'] !== $group || empty($found[$key])) {
                    continue;
                }

                foreach ($this->nearest($found[$key], $category['keep']) as $entry) {
                    $place = $entry['place'];
                    $items[] = [
                        'id' => null, 'category' => $key, 'tier' => NearbyRanking::tier($key), 'metres' => $entry['metres'],
                        'name' => $place->name, 'names' => $place->names, 'verified' => false, 'wikidata' => $place->wikidata !== null,
                        'shown' => $category['shown'], 'landmark' => false, 'inside' => false,
                    ];
                }
            }

            $items = [...$items, ...$this->landmarkItems($landmarks, $group)];

            if ($items !== []) {
                $groups[] = ['group' => $group, 'items' => NearbyRanking::arrange($group, $items)];
            }
        }

        return $groups;
    }

    /**
     * The curated landmarks near the point, with the distance to the closest
     * point of each one's real shape (zero when the point is inside an area).
     *
     * @return list<array{landmark: Landmark, metres: float, inside: bool}>
     */
    private function landmarks(float $lat, float $lng): array
    {
        $widest = max(NearbyRanking::LANDMARK_RADIUS);

        $found = [];

        $candidates = Landmark::query()
            ->whereRaw('MBRIntersects(shape, ST_GeomFromText(?, 4326))', [$this->box($lat, $lng, $widest)])
            ->get(['id', 'slug', 'kind', 'place_group', 'tier', 'name', 'names', 'wikidata', 'wikidata_labels', 'osm_refs', 'parts']);

        foreach ($candidates as $landmark) {
            $nearest = Geometry::nearest($lat, $lng, $landmark->parts);

            if ($nearest !== null) {
                $found[] = ['landmark' => $landmark, 'metres' => $nearest['metres'], 'inside' => $nearest['inside']];
            }
        }

        return $found;
    }

    /**
     * @param  list<array{landmark: Landmark, metres: float, inside: bool}>  $landmarks
     * @return list<Item>
     */
    private function landmarkItems(array $landmarks, string $group): array
    {
        $items = [];

        foreach ($landmarks as $entry) {
            $landmark = $entry['landmark'];

            if ($landmark->place_group !== $group || $entry['metres'] > NearbyRanking::LANDMARK_RADIUS[$landmark->tier]) {
                continue;
            }

            $items[] = [
                'id' => $landmark->slug, 'category' => 'lm_'.$landmark->kind, 'tier' => $landmark->tier, 'metres' => $entry['metres'],
                'name' => $landmark->name,
                // OpenStreetMap's own translations first, then Wikidata's labels; never invented.
                'names' => array_replace($landmark->wikidata_labels ?? [], $landmark->names ?? []) ?: null,
                'verified' => true, 'wikidata' => $landmark->wikidata !== null,
                'shown' => PHP_INT_MAX, 'landmark' => true, 'inside' => $entry['inside'],
            ];
        }

        usort($items, fn (array $a, array $b) => $a['metres'] <=> $b['metres']);

        return array_slice($items, 0, 10);
    }

    /**
     * What identifies the nearby landmarks, built once per computation so that
     * checking thousands of ordinary places stays cheap: OpenStreetMap objects,
     * Wikidata ids and folded names.
     *
     * @param  list<array{landmark: Landmark, metres: float, inside: bool}>  $landmarks
     * @return array{refs: array<string, true>, wikidata: array<string, true>, names: array<string, array<int, Landmark>>}
     */
    private function sameAs(array $landmarks): array
    {
        $index = ['refs' => [], 'wikidata' => [], 'names' => []];

        foreach ($landmarks as $entry) {
            $landmark = $entry['landmark'];

            foreach ($landmark->osm_refs as $ref) {
                $index['refs'][$ref] = true;
            }

            if ($landmark->wikidata !== null) {
                $index['wikidata'][$landmark->wikidata] = true;
            }

            foreach ([$landmark->name, ...array_values($landmark->names ?? []), ...array_values($landmark->wikidata_labels ?? [])] as $name) {
                $folded = Names::fold($name);

                if ($folded !== '') {
                    $index['names'][$folded][$landmark->id] = $landmark;
                }
            }
        }

        return $index;
    }

    /**
     * Whether an ordinary place is the same thing as one of the nearby curated
     * landmarks: the same OpenStreetMap object, the same Wikidata id, or the same
     * name within 300 m of its shape.
     *
     * @param  array{refs: array<string, true>, wikidata: array<string, true>, names: array<string, array<int, Landmark>>}  $same
     */
    private function isLandmark(Place $place, array $same): bool
    {
        if ($same['refs'] === []) {
            return false;
        }

        if (isset($same['refs'][$place->osm_type.$place->osm_id]) || ($place->wikidata !== null && isset($same['wikidata'][$place->wikidata]))) {
            return true;
        }

        foreach ($same['names'][Names::fold((string) $place->name)] ?? [] as $landmark) {
            $near = Geometry::nearest((float) $place->latitude, (float) $place->longitude, $landmark->parts);

            if ($near !== null && $near['metres'] <= 300) {
                return true;
            }
        }

        return false;
    }

    /** A square of "half a side" metres around the point, as well-known text. */
    private function box(float $lat, float $lng, int $half): string
    {
        $dLat = $half / 111320;
        $dLng = $half / (111320 * cos(deg2rad($lat)));

        return sprintf('POLYGON((%1$.6F %2$.6F, %1$.6F %4$.6F, %3$.6F %4$.6F, %3$.6F %2$.6F, %1$.6F %2$.6F))', $lat - $dLat, $lng - $dLng, $lat + $dLat, $lng + $dLng);
    }

    /**
     * The nearest few of a category. The same building mapped twice (a point and
     * an outline) shows once; two branches of a chain 40 m or more apart both show.
     *
     * @param  list<array{place: Place, metres: float}>  $entries
     * @return list<array{place: Place, metres: float}>
     */
    private function nearest(array $entries, int $limit): array
    {
        usort($entries, fn (array $a, array $b) => $a['metres'] <=> $b['metres']);
        $kept = [];

        foreach ($entries as $entry) {
            $twin = false;

            foreach ($kept as $other) {
                if ($this->plain($other['place']->name) === $this->plain($entry['place']->name)
                    && NearbyUniversities::km($other['place']->latitude, $other['place']->longitude, $entry['place']->latitude, $entry['place']->longitude) < 0.04) {
                    $twin = true;
                    break;
                }
            }

            if (! $twin) {
                $kept[] = $entry;
            }

            if (count($kept) === $limit) {
                break;
            }
        }

        return $kept;
    }

    private function plain(?string $name): string
    {
        return mb_strtolower(trim((string) $name));
    }
}
