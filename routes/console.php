<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\CalculateDashboardStatsJob;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('r2:clean-temp-references')->daily();
Schedule::job(new CalculateDashboardStatsJob)->hourly();
Schedule::command('orders:purge-expired')->hourly()->withoutOverlapping()->onOneServer()->runInBackground();
Schedule::command('orders:check-late')->hourly()->withoutOverlapping()->onOneServer()->runInBackground();
Schedule::command('orders:check-unclaimed')->hourly()->withoutOverlapping()->onOneServer()->runInBackground();
Schedule::command('orders:check-customer-timeouts')->hourly()->withoutOverlapping()->onOneServer()->runInBackground();
Schedule::command('files:purge-archived --months=3')->dailyAt('02:00')->withoutOverlapping()->onOneServer()->runInBackground();