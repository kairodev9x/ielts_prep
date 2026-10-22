<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Events;

use Domain\Shared\Enums\QuestionType;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A question type has just become a weakness (ADR-0011); not repeated while it stays one.
 */
final readonly class WeaknessIdentified implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $learnerId,
        public QuestionType $questionType,
        public float $mastery,
        public int $sampleSize,
    ) {}
}
