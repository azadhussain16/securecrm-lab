<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// In-app reminders for tasks due within the next 24 hours.
Schedule::command('tasks:remind')->hourly()->withoutOverlapping();
