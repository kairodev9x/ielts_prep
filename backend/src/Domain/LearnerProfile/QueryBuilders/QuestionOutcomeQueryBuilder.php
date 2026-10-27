<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\QueryBuilders;

use Domain\LearnerProfile\Models\QuestionOutcome;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<QuestionOutcome>
 */
final class QuestionOutcomeQueryBuilder extends Builder
{
    use OwnedByLearner;

    /**
     * The learner's outcomes of one question type, newest first; within one attempt
     * they keep the order they were recorded in.
     */
    public function latestOfType(int $learnerId, QuestionType $type): static
    {
        return $this->ownedBy($learnerId)
            ->where($this->qualifyColumn('question_type'), $type)
            ->orderByDesc($this->qualifyColumn('occurred_at'))
            ->orderByDesc($this->qualifyColumn('id'));
    }

    /**
     * One row per question the learner has answered among these, with the latest
     * `occurred_at`: when each was last practised.
     *
     * @param  list<int>  $questionIds
     */
    public function lastOccurrenceOf(int $learnerId, array $questionIds): static
    {
        return $this->ownedBy($learnerId)
            ->whereIn($this->qualifyColumn('question_id'), $questionIds)
            ->select($this->qualifyColumn('question_id'))
            ->selectRaw('max(occurred_at) as occurred_at')
            ->groupBy($this->qualifyColumn('question_id'));
    }
}
