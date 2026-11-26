<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:recover-attendance-uploads')->everyMinute()->withoutOverlapping();
Schedule::command('app:camera-prune-snapshots')->dailyAt('02:00')->withoutOverlapping();
