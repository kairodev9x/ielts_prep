<?php

declare(strict_types=1);

namespace Domain\Practice\Scoring;

use Domain\Exam\Contracts\Data\QuestionSnapshot;

/**
 * Right when the answer matches one of the accepted answers, ignoring letter case and
 * extra spaces only (ADR-0005): spelling, hyphens and number formats must match, and
 * "TRUE" on a YES / NO question is wrong. Accepted answers always fit the word limit,
 * so a matching answer does too.
 */
final class AcceptedAnswerPolicy implements ScoringPolicy
{
    public function score(QuestionSnapshot $question, string $answer): bool
    {
        return $question->answerKey->accepts($answer);
    }
}
