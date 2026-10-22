<?php

declare(strict_types=1);

namespace Domain\Practice\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class AttemptSubmitted implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $learnerId,
        public int $attemptId,
    ) {}
}
