<?php

namespace App\Providers;

use App\Domains\Occupancy\AggregateSuppressor;
use Illuminate\Support\ServiceProvider;

class PreviewServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AggregateSuppressor::class, fn () => new AggregateSuppressor(
            config('privacy.min_contributors'),
            config('privacy.min_group'),
        ));
    }
}
