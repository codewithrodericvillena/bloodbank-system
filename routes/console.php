<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Blood goes bad: flag units past their expiration date once a day.
Schedule::command('blood:expire')->dailyAt('00:05');

// Remind donors the day before their appointment.
Schedule::command('appointments:remind')->dailyAt('08:00');
