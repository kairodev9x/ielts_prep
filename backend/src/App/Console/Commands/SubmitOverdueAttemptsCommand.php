<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Domain\Practice\Actions\SubmitOverdueAttempts;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('practice:submit-overdue')]
#[Description('Submit and score Test attempts whose deadline has passed (ADR-0007).')]
final class SubmitOverdueAttemptsCommand extends Command
{
    public function handle(SubmitOverdueAttempts $action): int
    {
        $submitted = $action->execute();
        $this->info("Submitted {$submitted} overdue attempt(s).");

        return self::SUCCESS;
    }
}
