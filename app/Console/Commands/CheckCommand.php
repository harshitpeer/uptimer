<?php

namespace App\Console\Commands;

use App\Services\Monitoring\CheckRunner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('uptimer:check')]
#[Description('Check every monitor that is due, once. The scheduler does this for you')]
class CheckCommand extends Command
{
    public function handle(CheckRunner $runner): int
    {
        $checked = $runner->runDue();

        $this->components->info($checked === 0 ? 'Nothing is due right now.' : "Checked {$checked} monitor(s).");

        return self::SUCCESS;
    }
}
