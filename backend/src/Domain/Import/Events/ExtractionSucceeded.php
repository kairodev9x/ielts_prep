<?php

declare(strict_types=1);

namespace Domain\Import\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ExtractionSucceeded implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $learnerId,
        public int $importJobId,
        public int $examVersionId,
    ) {}
}
