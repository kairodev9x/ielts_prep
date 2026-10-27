<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Events;

use Domain\Shared\Enums\WritingCriterion;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class CriterionMasteryUpdated implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $learnerId,
        public WritingCriterion $criterion,
        public float $averageBand,
        public int $sampleSize,
    ) {}
}
