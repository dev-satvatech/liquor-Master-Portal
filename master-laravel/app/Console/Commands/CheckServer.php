<?php

namespace App\Console\Commands;

use App\Support\ServerCheck;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('portal:check-server')]
#[Description('Check if this server is ready for visitors. Changes nothing.')]
class CheckServer extends Command
{
    public function handle(ServerCheck $check): int
    {
        $results = $check->run();

        foreach ($results as ['level' => $level, 'name' => $name, 'advice' => $advice]) {
            $this->components->twoColumnDetail($name, match ($level) {
                ServerCheck::OK => '<fg=green;options=bold>OK</>',
                ServerCheck::WARNING => '<fg=yellow;options=bold>WARNING</>',
                default => '<fg=red;options=bold>PROBLEM</>',
            });

            if ($advice !== '') {
                $this->line("  {$advice}");
            }
        }

        $counts = array_count_values(array_column($results, 'level'));
        $problems = $counts[ServerCheck::PROBLEM] ?? 0;

        $this->newLine();
        $this->line("  Problems: {$problems}. Warnings: ".($counts[ServerCheck::WARNING] ?? 0).'.');

        return $problems === 0 ? self::SUCCESS : self::FAILURE;
    }
}
