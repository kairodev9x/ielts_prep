<?php

declare(strict_types=1);

namespace Domain\Practice\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class AttemptStarted implements ShouldDispatchAfterCommit
{
    /**
     * @param  string  $mode  AttemptMode value: "practice" or "test"
     */
    public function __construct(
        public int $learnerId,
        public int $attemptId,
        public int $examVersionId,
        public string $mode,
    ) {}
}
