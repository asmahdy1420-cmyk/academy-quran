<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Self-serve sandboxes (App\Sandbox): delete the expired ones every hour, keep the pool of ready ones full.
Schedule::command('sandbox:prune')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('sandbox:pool')->everyTenMinutes()->withoutOverlapping()->onOneServer();
