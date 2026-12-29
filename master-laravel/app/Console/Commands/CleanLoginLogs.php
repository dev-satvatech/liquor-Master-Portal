<?php

namespace App\Console\Commands;

use App\Support\LoginLogCleanup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('portal:clean-login-logs')]
#[Description('Delete old sign-in logs when the cleanup planned on the Settings page is due.')]
class CleanLoginLogs extends Command
{
    public function handle(LoginLogCleanup $cleanup): int
    {
        $deleted = $cleanup->runIfDue();

        $this->components->info($deleted === null ? 'The cleanup is off or not due yet.' : "{$deleted} sign-in logs deleted.");

        return self::SUCCESS;
    }
}
