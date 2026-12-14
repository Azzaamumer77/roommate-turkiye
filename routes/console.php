<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('listings:expire')->hourly();
Schedule::command('inquiries:cleanup --apply')->daily()->when(fn () => (bool) config('contact.retention.enabled'));
Schedule::command('queue:prune-failed --hours=720')->daily();
