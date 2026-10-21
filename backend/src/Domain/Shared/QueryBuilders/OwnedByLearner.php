<?php

declare(strict_types=1);

namespace Domain\Shared\QueryBuilders;

use Illuminate\Database\Eloquent\Builder;

/**
 * `ownedBy()` for query builders of tables with a `learner_id` column (ADR-0006).
 *
 * @phpstan-require-extends Builder
 */
trait OwnedByLearner
{
    public function ownedBy(int $learnerId): static
    {
        return $this->where($this->qualifyColumn('learner_id'), $learnerId);
    }
}
