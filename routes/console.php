<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('system:backup --trigger=scheduled')
    ->dailyAt('02:00')
    ->withoutOverlapping();

Schedule::command('system:health-check')
    ->dailyAt('02:30')
    ->withoutOverlapping();

Schedule::command('email-reports:dispatch-due')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('email-reports:cleanup')
    ->dailyAt('03:00')
    ->withoutOverlapping();
