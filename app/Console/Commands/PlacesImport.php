<?php

namespace App\Console\Commands;

use App\Domains\Places\PlaceImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PlacesImport extends Command
{
    protected $signature = 'places:import
        {file : A places file made by places:extract}
        {--area= : A name for the area the file covers, for example istanbul-pilot or turkey}
        {--batch=1000 : Rows per database insert}
        {--force : Accept a dataset much smaller than the active one}';

    protected $description = 'Load a places file as a new dataset; it becomes the active one only after it is validated';

    public function handle(PlaceImporter $importer): int
    {
        $area = (string) ($this->option('area') ?: 'unnamed');
        $started = microtime(true);

        try {
            $import = $importer->import((string) $this->argument('file'), $area, max(100, (int) $this->option('batch')), (bool) $this->option('force'), fn (string $line) => $this->line($line));
        } catch (\Throwable $error) {
            $this->error('Import failed: '.$error->getMessage());
            $this->line('The previously active dataset, if any, is unchanged.');

            return self::FAILURE;
        }

        $this->info(sprintf('Dataset %d is active: %d places in %.0f s. Peak memory %.0f MB.', $import->id, $import->places_count, microtime(true) - $started, memory_get_peak_usage(true) / 1048576));
        $this->table(['Category', 'Places'], DB::table('places')->where('import_id', $import->id)->selectRaw('category, count(*) as total')->groupBy('category')->orderByDesc('total')->get()->map(fn ($r) => [$r->category, $r->total])->all());

        return self::SUCCESS;
    }
}
