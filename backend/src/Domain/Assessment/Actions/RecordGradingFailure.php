<?php

declare(strict_types=1);

namespace Domain\Assessment\Actions;

use Domain\Assessment\Enums\GradingFailure;
use Domain\Assessment\Events\GradingFailed;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Assessment\States\Grading;
use Illuminate\Support\Facades\DB;

/**
 * Ends a grading as Failed with a reason the learner can see; they may grade again.
 */
final class RecordGradingFailure
{
    public function execute(int $submissionId, GradingFailure $failure, string $reason): void
    {
        DB::transaction(function () use ($submissionId, $failure, $reason): void {
            $submission = WritingSubmission::query()->lockForUpdate()->findOrFail($submissionId);
            // A late call (the queue giving up after the grading already ended) changes nothing.
            if (! $submission->state instanceof Grading) {
                return;
            }

            $submission->markAsFailed($failure, $reason);
            event(new GradingFailed(
                learnerId: $submission->learner_id,
                submissionId: $submission->id,
                failureCode: $failure->value,
            ));
        });
    }
}
