<?php

namespace App\Providers;

use App\Domains\Listing\Models\Listing;
use App\Domains\Messaging\Models\Inquiry;
use App\Domains\Occupancy\AggregateSuppressor;
use App\Domains\Property\Models\Property;
use App\Policies\InquiryPolicy;
use App\Policies\ListingPolicy;
use App\Policies\PropertyPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AggregateSuppressor::class, fn () => new AggregateSuppressor((int) config('privacy.min_group')));
    }

    public function boot(): void
    {
        Gate::policy(Property::class, PropertyPolicy::class);
        Gate::policy(Listing::class, ListingPolicy::class);
        Gate::policy(Inquiry::class, InquiryPolicy::class);
    }
}
