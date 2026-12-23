<?php

namespace App\Console\Commands;

use App\Domains\Places\Models\PlaceImport;
use Illuminate\Console\Command;

class PlacesStatus extends Command
{
    protected $signature = 'places:status';

    protected $description = 'Show the place datasets and which one is active';

    public function handle(): int
    {
        $this->table(
            ['Id', 'Area', 'Status', 'Places', 'Source', 'OSM data from', 'Imported', 'Error'],
            PlaceImport::query()->latest('id')->limit(10)->get()->map(fn (PlaceImport $i) => [
                $i->id, $i->area, $i->status, $i->places_count, $i->source_name, $i->source_timestamp?->toDateTimeString(), $i->finished_at?->toDateTimeString(), mb_substr((string) $i->error, 0, 60),
            ])->all(),
        );

        return self::SUCCESS;
    }
}
