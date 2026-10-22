<?php

declare(strict_types=1);

namespace Domain\Practice\Actions;

use Carbon\CarbonImmutable;
use Domain\Practice\Data\SubmitAttemptData;
use Domain\Practice\Models\Attempt;
use Domain\Practice\States\InProgress;
use Illuminate\Support\Facades\DB;

/**
 * Submits a Test attempt whose time is up (SPEC US-31 AC3). Does nothing to an attempt
 * that still has time or was already submitted.
 */
final class SubmitOverdueAttempt
{
    public function __construct(private readonly SubmitAttempt $submitAttempt) {}

    /**
     * @return bool whether the attempt was submitted now
     */
    public function execute(int $attemptId): bool
    {
        return DB::transaction(function () use ($attemptId): bool {
            $attempt = Attempt::query()->lockForUpdate()->findOrFail($attemptId);
            if (! $attempt->state instanceof InProgress || ! $attempt->isPastDeadline(CarbonImmutable::now())) {
                return false;
            }

            $this->submitAttempt->execute(new SubmitAttemptData(learnerId: $attempt->learner_id, attemptId: $attempt->id));

            return true;
        });
    }
}
