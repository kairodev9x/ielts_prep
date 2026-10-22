<?php

declare(strict_types=1);

namespace Domain\Exam\QueryBuilders;

use Domain\Exam\Models\Exam;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<Exam>
 */
final class ExamQueryBuilder extends Builder
{
    use OwnedByLearner;

    /**
     * The learner's exams for the library, newest first, with their versions.
     */
    public function libraryOf(int $learnerId): static
    {
        return $this->ownedBy($learnerId)
            ->with('versions')
            ->orderByDesc($this->qualifyColumn('created_at'))
            ->orderByDesc($this->qualifyColumn('id'));
    }
}
