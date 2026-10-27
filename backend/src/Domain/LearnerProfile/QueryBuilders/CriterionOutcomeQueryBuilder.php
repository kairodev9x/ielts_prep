<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\QueryBuilders;

use Domain\LearnerProfile\Models\CriterionOutcome;
use Domain\Shared\Enums\WritingCriterion;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<CriterionOutcome>
 */
final class CriterionOutcomeQueryBuilder extends Builder
{
    use OwnedByLearner;

    /**
     * The learner's bands on one criterion, newest essay first.
     */
    public function latestOf(int $learnerId, WritingCriterion $criterion): static
    {
        return $this->ownedBy($learnerId)
            ->where($this->qualifyColumn('criterion'), $criterion)
            ->orderByDesc($this->qualifyColumn('occurred_at'))
            ->orderByDesc($this->qualifyColumn('id'));
    }
}
