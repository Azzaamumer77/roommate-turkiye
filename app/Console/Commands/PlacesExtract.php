<?php

namespace App\Console\Commands;

use App\Domains\Places\Osm\OsmExtractor;
use Illuminate\Console\Command;

class PlacesExtract extends Command
{
    protected $signature = 'places:extract
        {pbf : An OpenStreetMap .osm.pbf file, for example Geofabrik\'s turkey-latest.osm.pbf}
        {output : The places file to write (one JSON object per line)}
        {--bbox= : Only this area: min latitude, min longitude, max latitude, max longitude}';

    protected $description = 'Read an OpenStreetMap file and write the places worth showing, ready for places:import';

    public function handle(OsmExtractor $extractor): int
    {
        $bbox = null;

        if ($this->option('bbox') !== null) {
            $parts = array_map('floatval', explode(',', (string) $this->option('bbox')));

            if (count($parts) !== 4 || $parts[0] >= $parts[2] || $parts[1] >= $parts[3]) {
                $this->error('--bbox must be "min latitude,min longitude,max latitude,max longitude".');

                return self::FAILURE;
            }

            $bbox = [$parts[0], $parts[1], $parts[2], $parts[3]];
        }

        $started = microtime(true);
        $result = $extractor->extract((string) $this->argument('pbf'), (string) $this->argument('output'), $bbox, fn (string $line) => $this->line($line));

        $this->info(sprintf(
            'Wrote %d places (%d nodes, %d ways, %d relations) in %.0f s. Peak memory %.0f MB.',
            $result['written'], $result['nodes'], $result['ways'], $result['relations'],
            microtime(true) - $started, memory_get_peak_usage(true) / 1048576,
        ));

        return self::SUCCESS;
    }
}
