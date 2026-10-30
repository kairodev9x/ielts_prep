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
     * The learner's exams for the library, newest first, with their versions: the ones in
     * use, or the archived ones (ADR-0021).
     */
    public function libraryOf(int $learnerId, bool $archived = false): static
    {
        return $this->ownedBy($learnerId)
            ->when(
                $archived,
                fn (self $query): self => $query->archived(),
                fn (self $query): self => $query->notArchived(),
            )
            ->with('versions')
            ->orderByDesc($this->qualifyColumn('created_at'))
            ->orderByDesc($this->qualifyColumn('id'));
    }

    public function notArchived(): static
    {
        return $this->whereNull($this->qualifyColumn('archived_at'));
    }

    public function archived(): static
    {
        return $this->whereNotNull($this->qualifyColumn('archived_at'));
    }
}
