<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\ListingPresenter;
use App\Domains\Listing\Models\Listing;
use App\Domains\Reference\ImportReferenceData;
use App\Models\User;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Kit tests are PHPUnit classes and set themselves up; these are Pest files.
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature/Phase1', 'Feature/Phase2', 'Feature/Phase3');
pest()->extend(TestCase::class)->in('Arch');

function user(array $attributes = []): User
{
    return User::factory()->create($attributes);
}

function staff(StaffRole $role): User
{
    return user()->assignRole($role->value);
}

/** Real reference data plus the labelled sample homes. */
function seedSamples(): void
{
    app(ImportReferenceData::class)->run();
    app()->call([new SampleDataSeeder, 'run']);
}

function sampleListing(string $type, string $district): Listing
{
    return Listing::query()
        ->whereHas('type', fn ($q) => $q->where('code', $type))
        ->whereHas('property.district', fn ($q) => $q->where('name', $district))
        ->firstOrFail();
}

function listingUrl(Listing $listing, string $prefix = ''): string
{
    return $prefix.'/ilan/'.app(ListingPresenter::class)->slug($listing);
}
