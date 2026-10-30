<?php

declare(strict_types=1);

namespace Domain\Practice\QueryBuilders;

use Carbon\CarbonImmutable;
use Domain\Practice\Data\AttemptHistoryFilter;
use Domain\Practice\Enums\AttemptMode;
use Domain\Practice\Models\Attempt;
use Domain\Practice\States\InProgress;
use Domain\Practice\States\Scored;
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

    /**
     * The learner's scored attempts, latest first: the attempt history (SPEC US-34). An
     * attempt in progress is not history yet (AC5).
     */
    public function historyOf(AttemptHistoryFilter $filter): static
    {
        return $this->ownedBy($filter->learnerId)
            ->where($this->qualifyColumn('state'), Scored::name())
            ->when($filter->examVersionIds !== null, fn (self $query): self => $query->whereIn($this->qualifyColumn('exam_version_id'), $filter->examVersionIds ?? []))
            ->when($filter->mode !== null, fn (self $query): self => $query->where($this->qualifyColumn('mode'), $filter->mode))
            ->orderByDesc($this->qualifyColumn('scored_at'))
            ->orderByDesc($this->qualifyColumn('id'));
    }

    /**
     * The learner's scored Test attempts, oldest first: the Reading band over time (SPEC US-50 AC4).
     */
    public function bandHistoryOf(int $learnerId): static
    {
        return $this->ownedBy($learnerId)
            ->where($this->qualifyColumn('mode'), AttemptMode::Test)
            ->where($this->qualifyColumn('state'), Scored::name())
            ->orderBy($this->qualifyColumn('scored_at'))
            ->orderBy($this->qualifyColumn('id'));
    }
}
