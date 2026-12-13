<?php

namespace App\Console\Commands;

use App\Domains\Reference\ImportReferenceData;
use Illuminate\Console\Command;

class ImportReference extends Command
{
    protected $signature = 'reference:import {--neighborhoods= : Import only this district_code,name CSV} {--source=ibb : Data source key for --neighborhoods}';

    protected $description = 'Load locations, universities, nationalities and platform terms';

    public function handle(ImportReferenceData $import): int
    {
        $file = $this->option('neighborhoods');

        $report = $file
            ? ['neighborhoods' => $import->neighborhoods($file, (string) $this->option('source'))]
            : $import->run();

        $this->table(['Dataset', 'Rows', 'New'], array_map(
            fn (string $name, array $r) => [$name, $r['total'], $r['created']], array_keys($report), $report));

        return self::SUCCESS;
    }
}
