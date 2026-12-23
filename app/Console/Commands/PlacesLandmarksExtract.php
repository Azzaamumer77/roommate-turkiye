<?php

namespace App\Console\Commands;

use App\Domains\Places\Landmarks\LandmarkExtractor;
use App\Domains\Places\Landmarks\LandmarkSpec;
use Illuminate\Console\Command;

class PlacesLandmarksExtract extends Command
{
    protected $signature = 'places:landmarks-extract {pbf : The .osm.pbf file} {output : Where to write the candidates (NDJSON)} {--list=database/landmarks/istanbul.php : The curated list}';

    protected $description = 'Read landmark candidates, with their real geometry, out of an OpenStreetMap extract';

    public function handle(LandmarkExtractor $extractor): int
    {
        $started = microtime(true);
        $result = $extractor->extract(
            $this->argument('pbf'),
            $this->argument('output'),
            LandmarkSpec::load(base_path((string) $this->option('list'))),
            fn (string $message) => $this->line($message),
        );

        $this->info(sprintf('Wrote %d candidates (%d nodes, %d ways, %d relations) in %.0f s. Peak memory %.0f MB.', $result['written'], $result['nodes'], $result['ways'], $result['relations'], microtime(true) - $started, memory_get_peak_usage(true) / 1048576));

        return self::SUCCESS;
    }
}
