<?php

use App\Models\ApiRequestLog;
use App\Models\LoginLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Deletes API request logs older than portal.api.log_days, and sign-in logs as chosen on the Settings page.
// The server must run the scheduler.
Schedule::command('model:prune', ['--model' => [ApiRequestLog::class, LoginLog::class]])->daily();

// Needed for the catalog cache when CACHE_STORE is "database", which is the default.
Schedule::command('portal:prune-cache')->hourly();
