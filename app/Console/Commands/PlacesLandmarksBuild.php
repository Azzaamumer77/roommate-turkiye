<?php

namespace App\Console\Commands;

use App\Domains\Places\Landmarks\LandmarkBuilder;
use App\Domains\Places\Landmarks\LandmarkSpec;
use Illuminate\Console\Command;

class PlacesLandmarksBuild extends Command
{
    protected $signature = 'places:landmarks-build {candidates : The file written by places:landmarks-extract} {--list=database/landmarks/istanbul.php : The curated list} {--wikidata : Also fetch Wikidata labels (one public request per 50 ids)}';

    protected $description = 'Verify the curated landmarks against the extracted OpenStreetMap data and store them';

    public function handle(LandmarkBuilder $builder): int
    {
        $report = $builder->build(
            $this->argument('candidates'),
            LandmarkSpec::load(base_path((string) $this->option('list'))),
            (bool) $this->option('wikidata'),
            fn (string $message) => $this->line($message),
        );

        $this->table(['Landmark', 'OSM name', 'Objects', 'Geometry', 'Wikidata'], array_map(fn (array $m) => [$m['slug'], $m['name'], $m['refs'], $m['geometry'], $m['wikidata']], $report['matched']));
        $this->line('Source: '.$report['source']);
        $this->info(sprintf('%d verified and stored.', count($report['matched'])));

        foreach (['missing' => 'Not found in the data (not shown)', 'point_only' => 'Only a centre point exists, so not shown', 'conflicts' => 'Several Wikidata ids (check)'] as $key => $title) {
            if ($report[$key] !== []) {
                $this->warn($title.': '.implode(', ', $report[$key]));
            }
        }

        return self::SUCCESS;
    }
}
