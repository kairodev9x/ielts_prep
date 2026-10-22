<?php

declare(strict_types=1);

namespace Domain\Import\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ExtractionFailed implements ShouldDispatchAfterCommit
{
    /**
     * @param  string  $failureCode  an ImportFailure value, e.g. "invalid_ai_response"
     */
    public function __construct(
        public int $learnerId,
        public int $importJobId,
        public string $failureCode,
    ) {}
}
