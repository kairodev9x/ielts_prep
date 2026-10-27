<?php

declare(strict_types=1);

namespace Domain\Assessment\QueryBuilders;

use Domain\Assessment\Models\WritingSubmission;
use Domain\Assessment\States\Graded;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<WritingSubmission>
 */
final class WritingSubmissionQueryBuilder extends Builder
{
    use OwnedByLearner;

    /**
     * The learner's essays, newest first (SPEC US-42).
     */
    public function historyOf(int $learnerId): static
    {
        return $this->ownedBy($learnerId)
            ->orderByDesc($this->qualifyColumn('submitted_at'))
            ->orderByDesc($this->qualifyColumn('id'));
    }

    /**
     * The learner's graded essays, oldest first: the Writing band over time (SPEC US-50 AC4).
     */
    public function bandHistoryOf(int $learnerId): static
    {
        return $this->ownedBy($learnerId)
            ->where($this->qualifyColumn('state'), Graded::name())
            ->orderBy($this->qualifyColumn('graded_at'))
            ->orderBy($this->qualifyColumn('id'));
    }
}
