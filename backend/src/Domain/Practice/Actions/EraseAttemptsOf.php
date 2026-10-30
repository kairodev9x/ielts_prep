<?php

declare(strict_types=1);

namespace Domain\Practice\Actions;

use Domain\Practice\Models\Attempt;

/**
 * Deletes every attempt of a learner whose account is deleted (ADR-0020); answers
 * follow their attempt (cascade).
 */
final class EraseAttemptsOf
{
    public function execute(int $learnerId): void
    {
        Attempt::query()->ownedBy($learnerId)->delete();
    }
}
