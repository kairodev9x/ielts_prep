<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Events;

use Domain\Shared\Enums\WritingCriterion;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A Writing criterion has just become a weakness (ADR-0011); not repeated while it stays one.
 */
final readonly class CriterionWeaknessIdentified implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $learnerId,
        public WritingCriterion $criterion,
        public float $averageBand,
    ) {}
}
