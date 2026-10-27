<?php

declare(strict_types=1);

namespace Domain\Practice\Scoring;

use Domain\Exam\Contracts\Data\QuestionGroupSnapshot;

/**
 * Each question on its own: right when the answer matches one of its accepted answers,
 * ignoring letter case and extra spaces only (ADR-0005): spelling, hyphens and number
 * formats must match, and "TRUE" on a YES / NO question is wrong. Accepted answers
 * always fit the word limit, so a matching answer does too.
 */
final class AcceptedAnswerPolicy implements ScoringPolicy
{
    public function score(QuestionGroupSnapshot $group, array $answers): array
    {
        $marks = [];
        foreach ($group->questions as $question) {
            $answer = $answers[$question->id] ?? null;
            $marks[$question->id] = $answer !== null && $question->answerKey->accepts($answer);
        }

        return $marks;
    }
}
