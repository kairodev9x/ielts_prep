<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Test attempts past their deadline are submitted even if the learner left (ADR-0007).
Schedule::command('practice:submit-overdue')->everyMinute()->withoutOverlapping();
