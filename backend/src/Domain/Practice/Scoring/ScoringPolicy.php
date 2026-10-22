<?php

declare(strict_types=1);

namespace Domain\Practice\Scoring;

use Domain\Exam\Contracts\Data\QuestionSnapshot;

/**
 * How one kind of question is marked (ADR-0005). The answer is what the learner
 * saved; an unanswered question is never passed here.
 */
interface ScoringPolicy
{
    public function score(QuestionSnapshot $question, string $answer): bool;
}
