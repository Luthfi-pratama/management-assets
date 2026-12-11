<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tickets:check-sla')->everyFiveMinutes();
Schedule::command('tickets:auto-close')->dailyAt('01:00');
Schedule::command('maintenance:check-due')->dailyAt('06:00');
Schedule::command('warranty:check')->dailyAt('06:30');
Schedule::command('approvals:remind')->dailyAt('08:00');
Schedule::command('loans:check-overdue')->dailyAt('08:00');
