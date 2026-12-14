<?php

namespace App\Console\Commands;

use App\Domains\Messaging\Retention;
use Illuminate\Console\Command;

class CleanupInquiries extends Command
{
    protected $signature = 'inquiries:cleanup {--apply : Delete. Without this it only counts.}';

    protected $description = 'Delete closed inquiries and handled reports that are past their retention period';

    public function handle(Retention $retention): int
    {
        $apply = (bool) $this->option('apply');
        $counts = $retention->run($apply);

        $this->info($apply ? 'Deleted:' : 'Dry run, nothing was deleted. Would delete:');
        foreach ($counts as $name => $count) {
            $this->line("  $name: $count");
        }

        return self::SUCCESS;
    }
}
