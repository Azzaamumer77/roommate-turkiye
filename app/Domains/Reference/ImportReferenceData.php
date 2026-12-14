<?php

namespace App\Domains\Reference;

use App\Domains\Reference\Models\Amenity;
use App\Domains\Reference\Models\District;
use App\Domains\Reference\Models\HouseRule;
use App\Domains\Reference\Models\Language;
use App\Domains\Reference\Models\ListingType;
use App\Domains\Reference\Models\Nationality;
use App\Domains\Reference\Models\PropertyType;
use App\Domains\Reference\Models\Province;
use App\Domains\Reference\Models\ReferenceModel;
use App\Domains\Reference\Models\University;
use Illuminate\Support\Facades\DB;
use Locale;
use ResourceBundle;
use RuntimeException;

/**
 * Loads database/data into the reference tables. Safe to repeat: rows are matched
 * by key, never deleted, and an administrator's active/inactive choice and
 * edited display names are preserved.
 */
final class ImportReferenceData
{
    /** Languages offered for residents and listings (ISO 639 codes). */
    private const LANGUAGES = ['tr', 'en', 'ur', 'ar', 'ru', 'es', 'fa', 'az', 'kk', 'ky', 'uz', 'tk', 'ug', 'ku', 'de', 'fr', 'it', 'pt', 'nl', 'pl', 'ro', 'bg', 'el', 'uk', 'ka', 'hy', 'sq', 'bs', 'sr', 'hi', 'bn', 'pa', 'ps', 'id', 'ms', 'zh', 'ja', 'ko', 'vi', 'th', 'so', 'sw', 'am', 'ha', 'he'];

    private const SOURCES = [
        'geonames' => ['GeoNames', 'https://www.geonames.org', 'CC BY 4.0', 'GeoNames (CC BY 4.0)'],
        'ibb' => ['İBB Open Data: Muhtarlık Adres Bilgileri', 'https://data.ibb.gov.tr/dataset/muhtarlik-adres-bilgileri', 'İBB Open Data Licence 1.0', 'İstanbul Büyükşehir Belediyesi Açık Veri'],
        'wikidata' => ['Wikidata', 'https://www.wikidata.org', 'CC0 1.0', null],
        'cldr' => ['Unicode CLDR (PHP intl)', 'https://cldr.unicode.org', 'Unicode License', null],
        'platform' => ['RoomMate Türkiye', null, 'Own content', null],
    ];

    /** @return array<string, array{total: int, created: int}> */
    public function run(?int $userId = null, ?string $directory = null): array
    {
        $directory ??= database_path('data');

        return DB::transaction(function () use ($directory, $userId) {
            $report = [];

            $rows = $this->csv("$directory/provinces.csv");
            $report['provinces'] = $this->load(Province::class, 'geonames', 'provinces', $userId, array_map(
                fn (array $r) => [['code' => $r['code']], ['name' => $r['name'], 'latitude' => $r['latitude'], 'longitude' => $r['longitude']]], $rows));

            $provinces = Province::pluck('id', 'code');
            $rows = $this->csv("$directory/districts.csv");
            $report['districts'] = $this->load(District::class, 'geonames', 'districts', $userId, array_map(
                fn (array $r) => [['code' => $r['code']], ['province_id' => $provinces[$r['province_code']], 'name' => $r['name'], 'latitude' => $r['latitude'], 'longitude' => $r['longitude']]], $rows));

            $report['neighborhoods'] = $this->neighborhoods("$directory/neighborhoods.csv", 'ibb', $userId);

            $rows = $this->csv("$directory/universities.csv");
            $report['universities'] = $this->load(University::class, 'wikidata', 'universities', $userId, array_map(
                fn (array $r) => [['code' => $r['code']], ['name' => $r['name'], 'name_en' => $r['name_en'] ?: null, 'province_id' => $provinces[$r['province_code']] ?? null,
                    // Blank where no reliable position is known.
                    'latitude' => ($r['latitude'] ?? '') ?: null, 'longitude' => ($r['longitude'] ?? '') ?: null]], $rows));

            $countries = [];
            foreach (ResourceBundle::create('en', 'ICUDATA-region')->get('Countries') as $code => $name) {
                // Two-letter codes only, leaving out groupings and pseudo regions.
                if (preg_match('/^[A-Z]{2}$/', $code) && ! in_array($code, ['AC', 'CP', 'CQ', 'DG', 'EA', 'EU', 'EZ', 'IC', 'QO', 'TA', 'UN', 'XA', 'XB', 'ZZ'], true)) {
                    $countries[] = [['code' => $code], ['names' => $this->localized(fn (string $l) => (string) Locale::getDisplayRegion('-'.$code, $l))]];
                }
            }
            $report['nationalities'] = $this->load(Nationality::class, 'cldr', 'nationalities', $userId, $countries);

            $report['languages'] = $this->load(Language::class, 'cldr', 'languages', $userId, array_map(
                fn (string $code) => [['code' => $code], ['names' => $this->localized(fn (string $l) => (string) Locale::getDisplayLanguage($code, $l))]], self::LANGUAGES));

            $report['property_types'] = $this->terms(PropertyType::class, 'property_types', Terms::PROPERTY_TYPES, $userId);
            $report['listing_types'] = $this->terms(ListingType::class, 'listing_types', Terms::LISTING_TYPES, $userId);
            $report['amenities'] = $this->terms(Amenity::class, 'amenities', [...Terms::PROPERTY_AMENITIES, ...Terms::ROOM_AMENITIES], $userId);
            Amenity::whereIn('code', array_keys(Terms::ROOM_AMENITIES))->update(['scope' => 'room']);
            $report['house_rules'] = $this->terms(HouseRule::class, 'house_rules', Terms::HOUSE_RULES, $userId);

            return $report;
        });
    }

    /**
     * Imports a "district_code,name" file, for example from a newly licensed source.
     *
     * @return array{total: int, created: int}
     */
    public function neighborhoods(string $file, string $sourceKey, ?int $userId = null): array
    {
        $districts = District::pluck('id', 'code');
        $sourceId = $this->source($sourceKey);
        $now = now();
        $total = 0;
        $before = DB::table('neighborhoods')->count();

        foreach (array_chunk($this->csv($file), 500) as $chunk) {
            $rows = [];
            foreach ($chunk as $r) {
                if (! isset($districts[$r['district_code']])) {
                    throw new RuntimeException("Unknown district code: {$r['district_code']}");
                }
                $rows[] = ['district_id' => $districts[$r['district_code']], 'name' => $r['name'], 'data_source_id' => $sourceId, 'created_at' => $now, 'updated_at' => $now];
            }
            DB::table('neighborhoods')->upsert($rows, ['district_id', 'name'], ['name']);
            $total += count($rows);
        }

        $report = ['total' => $total, 'created' => DB::table('neighborhoods')->count() - $before];
        $this->log($sourceId, 'neighborhoods', $file === '' ? '' : (string) hash_file('sha256', $file), $report, $userId);

        return $report;
    }

    /**
     * @param  class-string<ReferenceModel>  $model
     * @param  list<array{0: array<string, string>, 1: array<string, mixed>}>  $rows  key and attributes
     * @return array{total: int, created: int}
     */
    private function load(string $model, string $sourceKey, string $dataset, ?int $userId, array $rows): array
    {
        $sourceId = $this->source($sourceKey);
        $existing = $model::query()->get()->keyBy('code');
        $created = 0;

        foreach ($rows as [$key, $attributes]) {
            $row = $existing->get($key['code']) ?? new $model($key);
            $created += $row->exists ? 0 : 1;

            if ($row->exists && $row->names !== null) {
                unset($attributes['names']);
            }

            // Saving an unchanged row runs no query.
            $row->fill([...$attributes, 'data_source_id' => $sourceId])->save();
        }

        $report = ['total' => count($rows), 'created' => $created];
        $this->log($sourceId, $dataset, hash('sha256', (string) json_encode($rows)), $report, $userId);

        return $report;
    }

    /**
     * @param  class-string<ReferenceModel>  $model
     * @param  array<string, list<string>>  $terms
     * @return array{total: int, created: int}
     */
    private function terms(string $model, string $dataset, array $terms, ?int $userId): array
    {
        $rows = [];
        foreach (array_keys($terms) as $position => $code) {
            $rows[] = [['code' => $code], ['names' => array_combine(Terms::LOCALES, $terms[$code]), 'position' => $position]];
        }

        return $this->load($model, 'platform', $dataset, $userId, $rows);
    }

    /**
     * @param  callable(string): string  $name
     * @return array<string, string>
     */
    private function localized(callable $name): array
    {
        return array_combine(Terms::LOCALES, array_map($name, Terms::LOCALES));
    }

    private function source(string $key): int
    {
        [$name, $url, $licence, $attribution] = self::SOURCES[$key];

        DB::table('data_sources')->updateOrInsert(['key' => $key], compact('name', 'url', 'licence', 'attribution'));

        return (int) DB::table('data_sources')->where('key', $key)->value('id');
    }

    /** @param  array{total: int, created: int}  $report */
    private function log(int $sourceId, string $dataset, string $checksum, array $report, ?int $userId): void
    {
        DB::table('reference_imports')->insert([
            'data_source_id' => $sourceId, 'dataset' => $dataset, 'checksum' => $checksum,
            'rows_total' => $report['total'], 'rows_created' => $report['created'],
            'imported_by' => $userId, 'created_at' => now(),
        ]);
    }

    /** @return list<array<string, string>> */
    private function csv(string $file): array
    {
        $handle = is_file($file) ? fopen($file, 'r') : false;
        if ($handle === false) {
            throw new RuntimeException("Missing data file: $file");
        }

        $header = fgetcsv($handle, escape: '');
        $rows = [];
        while (($line = fgetcsv($handle, escape: '')) !== false) {
            $rows[] = array_combine(array_map(strval(...), (array) $header), $line);
        }
        fclose($handle);

        return $rows;
    }
}
