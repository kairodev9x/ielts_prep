<?php

declare(strict_types=1);

namespace Domain\Practice\QueryBuilders;

use Domain\Practice\Models\Attempt;
use Domain\Practice\States\InProgress;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<Attempt>
 */
final class AttemptQueryBuilder extends Builder
{
    use OwnedByLearner;

    public function inProgress(): static
    {
        return $this->where($this->qualifyColumn('state'), InProgress::name());
    }
}
