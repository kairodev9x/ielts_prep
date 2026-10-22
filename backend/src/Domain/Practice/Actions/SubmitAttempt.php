<?php

declare(strict_types=1);

namespace Domain\Practice\Actions;

use Carbon\CarbonImmutable;
use Domain\Practice\Data\SubmitAttemptData;
use Domain\Practice\Events\AttemptSubmitted;
use Domain\Practice\Models\Attempt;
use Domain\Practice\States\InProgress;
use Illuminate\Support\Facades\DB;

/**
 * "Nộp bài" (SPEC US-30 AC5, US-31 AC3): freezes the answers and scores them right away.
 * Submitting an attempt that is already submitted returns it unchanged, so a double
 * click or the deadline sweep racing the learner is harmless.
 */
final class SubmitAttempt
{
    public function __construct(private readonly ScoreAttempt $scoreAttempt) {}

    public function execute(SubmitAttemptData $data): Attempt
    {
        return DB::transaction(function () use ($data): Attempt {
            // Serialises with SaveAnswer: no answer is saved after this.
            $attempt = Attempt::query()->ownedBy($data->learnerId)->lockForUpdate()->findOrFail($data->attemptId);
            if (! $attempt->state instanceof InProgress) {
                return $attempt;
            }

            $attempt->submit(CarbonImmutable::now());
            event(new AttemptSubmitted(learnerId: $attempt->learner_id, attemptId: $attempt->id));

            return $this->scoreAttempt->execute($attempt->id);
        });
    }
}
