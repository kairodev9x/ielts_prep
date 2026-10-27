<?php

declare(strict_types=1);

namespace Domain\Practice\Scoring;

use Domain\Exam\Contracts\Data\QuestionGroupSnapshot;

/**
 * How one kind of question group is marked (ADR-0005). A whole group is marked at once
 * because in some kinds the answers depend on each other ("Choose TWO letters" in
 * either order).
 */
interface ScoringPolicy
{
    /**
     * @param  array<int, string>  $answers  the learner's saved answers by question id; unanswered questions are left out
     * @return array<int, bool> whether each question of the group is right, by question id
     */
    public function score(QuestionGroupSnapshot $group, array $answers): array;
}
