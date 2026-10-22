<?php

declare(strict_types=1);

namespace Domain\Assessment\QueryBuilders;

use Domain\Assessment\Models\WritingSubmission;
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
}
