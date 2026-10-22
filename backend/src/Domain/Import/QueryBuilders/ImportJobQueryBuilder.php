<?php

declare(strict_types=1);

namespace Domain\Import\QueryBuilders;

use Domain\Import\Models\ImportJob;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<ImportJob>
 */
final class ImportJobQueryBuilder extends Builder
{
    use OwnedByLearner;

    /**
     * The learner's imports, newest first (SPEC US-11 AC1).
     */
    public function listOf(int $learnerId): static
    {
        return $this->ownedBy($learnerId)
            ->with('sourceDocument')
            ->orderByDesc($this->qualifyColumn('created_at'))
            ->orderByDesc($this->qualifyColumn('id'));
    }
}
