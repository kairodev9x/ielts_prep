<?php

declare(strict_types=1);

namespace Domain\Practice\Data;

use Spatie\LaravelData\Data;

final class SubmitAttemptData extends Data
{
    public function __construct(
        public readonly int $learnerId,
        public readonly int $attemptId,
    ) {}
}
