<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('shop-hub:sync')->everyMinute()->withoutOverlapping();
// Hourly so a missed cron minute is caught by the next run; shops already suspended are skipped.
Schedule::command('subscriptions:suspend-shops-without-plan')->hourlyAt(10)->withoutOverlapping();

Schedule::command('subscriptions:send-expiry-notices')
    ->dailyAt('09:00')
    ->timezone('Asia/Karachi')
    ->withoutOverlapping();

Schedule::command('demo:reset')
    ->dailyAt(config('demo.reset_time', '03:00'))
    ->timezone('Asia/Karachi')
    ->withoutOverlapping();
