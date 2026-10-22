<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Events;

use Domain\Shared\Enums\QuestionType;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class QuestionTypeMasteryUpdated implements ShouldDispatchAfterCommit
{
    /**
     * @param  float  $mastery  share of right answers, 0–1
     */
    public function __construct(
        public int $learnerId,
        public QuestionType $questionType,
        public float $mastery,
        public int $sampleSize,
    ) {}
}
