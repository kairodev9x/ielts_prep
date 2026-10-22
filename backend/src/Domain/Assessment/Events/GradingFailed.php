<?php

declare(strict_types=1);

namespace Domain\Assessment\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class GradingFailed implements ShouldDispatchAfterCommit
{
    /**
     * @param  string  $failureCode  GradingFailure value
     */
    public function __construct(
        public int $learnerId,
        public int $submissionId,
        public string $failureCode,
    ) {}
}
