<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('source:refresh')->everySixHours();
// Every minute, so a listing outlives its Source's retention by a minute at most.
Schedule::command('listings:prune')->everyMinute()->withoutOverlapping();
