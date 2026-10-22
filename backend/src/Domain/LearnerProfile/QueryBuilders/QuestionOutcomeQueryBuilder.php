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
}
