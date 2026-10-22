<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Data;

use Domain\LearnerProfile\ValueObjects\Mastery;
use Domain\Shared\Enums\QuestionType;

/**
 * Where the learner stands on one question type; no mastery before the first answer.
 */
final readonly class QuestionTypeStanding
{
    public function __construct(
        public QuestionType $questionType,
        public ?Mastery $mastery,
    ) {}
}
