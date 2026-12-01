<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('photos:purge-expired')
    ->dailyAt('03:00')
    ->timezone(config('app.display_timezone'))
    ->withoutOverlapping();
