<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily at 12:00 AM (midnight) check and update expired subscriptions
Schedule::command('subscriptions:check-expired')
    ->dailyAt('00:00')
    ->name('check-expired-subscriptions')
    ->withoutOverlapping();

// Keep the visitor log at 13 months
Schedule::command('visitors:prune')
    ->dailyAt('03:30')
    ->name('prune-visitors')
    ->withoutOverlapping();

// DB-IP publishes a new IP location database every month
Schedule::command('geoip:update')
    ->monthlyOn(3, '04:00')
    ->name('update-geoip')
    ->withoutOverlapping();
