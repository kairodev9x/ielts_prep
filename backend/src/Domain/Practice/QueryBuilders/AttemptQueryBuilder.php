<?php

declare(strict_types=1);

namespace Domain\Practice\QueryBuilders;

use Carbon\CarbonImmutable;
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

    /**
     * Test attempts still in progress past their deadline and its grace period (ADR-0007).
     */
    public function overdue(CarbonImmutable $now): static
    {
        return $this->inProgress()
            ->whereNotNull($this->qualifyColumn('deadline'))
            ->where($this->qualifyColumn('deadline'), '<', $now->subSeconds(Attempt::DEADLINE_GRACE_SECONDS));
    }
}
