<?php

use App\Models\ApiRequestLog;
use App\Models\Option;
use App\Support\ServerCheck;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Deletes API request logs older than portal.api.log_days. The server must run the scheduler.
Schedule::command('model:prune', ['--model' => [ApiRequestLog::class]])->daily();

// Deletes old sign-in logs at the time chosen on the Settings page. Does nothing until then.
Schedule::command('portal:clean-login-logs')->everyMinute()->withoutOverlapping(60);

// Needed for the catalog cache when CACHE_STORE is "database", which is the default.
Schedule::command('portal:prune-cache')->hourly();

// Shows portal:check-server that the server runs the scheduler.
Schedule::call(fn () => Option::store([ServerCheck::SCHEDULER_LAST_RUN => now()->utc()->toDateTimeString()]))
    ->everyMinute()->name('portal:scheduler-last-run');
