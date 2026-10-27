<?php

declare(strict_types=1);

namespace Domain\Practice\Scoring;

use Domain\Exam\Contracts\Data\QuestionGroupSnapshot;
use Domain\Shared\ValueObjects\AnswerKey;

/**
 * "Choose TWO letters, A–E" (ADR-0005): the key printed as "14–15 IN EITHER ORDER B, D"
 * is the set of letters of the whole group, not one letter per number. A question is
 * right when its letter is in that set and no earlier question of the group gave it,
 * so B and D score 2 whichever question holds which letter, and B twice scores 1.
 */
final class AnyOrderLettersPolicy implements ScoringPolicy
{
    public function score(QuestionGroupSnapshot $group, array $answers): array
    {
        $marks = [];
        $given = [];
        foreach ($group->questions as $question) {
            $answer = $answers[$question->id] ?? null;
            if ($answer === null) {
                $marks[$question->id] = false;

                continue;
            }

            $marks[$question->id] = ! $this->alreadyGiven($given, $answer) && $this->inKey($group, $answer);
            $given[] = $answer;
        }

        return $marks;
    }

    /**
     * @param  list<string>  $given
     */
    private function alreadyGiven(array $given, string $answer): bool
    {
        foreach ($given as $earlier) {
            if (AnswerKey::same($earlier, $answer)) {
                return true;
            }
        }

        return false;
    }

    private function inKey(QuestionGroupSnapshot $group, string $answer): bool
    {
        foreach ($group->questions as $question) {
            if ($question->answerKey->accepts($answer)) {
                return true;
            }
        }

        return false;
    }
}
