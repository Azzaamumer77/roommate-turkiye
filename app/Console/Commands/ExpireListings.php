<?php

namespace App\Console\Commands;

use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use Illuminate\Console\Command;

class ExpireListings extends Command
{
    protected $signature = 'listings:expire';

    protected $description = 'Expire listings whose publication period has ended';

    public function handle(ListingWorkflow $workflow): int
    {
        $due = Listing::query()
            ->whereIn('status', [ListingStatus::Published->value, ListingStatus::Paused->value])
            ->whereNull('archived_at')
            ->where('expires_at', '<=', now())
            ->get();

        $due->each(fn (Listing $listing) => $workflow->transition($listing, ListingStatus::Expired));
        $this->info("Expired: {$due->count()}");

        return self::SUCCESS;
    }
}
