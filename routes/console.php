<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sinkronisasi otomatis video terbaru dari channel YouTube setiap 6 jam (via Cron Job `artisan schedule:run`).
Schedule::command('youtube:sync-channel')
    ->everySixHours()
    ->withoutOverlapping();
