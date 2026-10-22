<?php

declare(strict_types=1);

namespace Domain\Assessment\Data;

use Spatie\LaravelData\Data;

final class RetryGradingData extends Data
{
    public function __construct(
        public readonly int $learnerId,
        public readonly int $submissionId,
    ) {}
}
