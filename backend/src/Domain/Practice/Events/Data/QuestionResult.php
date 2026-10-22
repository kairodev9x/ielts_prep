<?php

declare(strict_types=1);

namespace Domain\Practice\Events\Data;

use Carbon\CarbonImmutable;
use Domain\Shared\Enums\QuestionType;

/**
 * How the learner did on one question of a scored attempt — what LearnerProfile
 * measures mastery from (ADR-0011).
 */
final readonly class QuestionResult
{
    /**
     * @param  int  $questionId  Exam domain id
     * @param  CarbonImmutable|null  $answeredAt  last autosave of the answer; null when unanswered
     */
    public function __construct(
        public int $questionId,
        public QuestionType $questionType,
        public bool $isCorrect,
        public ?CarbonImmutable $answeredAt,
    ) {}
}
