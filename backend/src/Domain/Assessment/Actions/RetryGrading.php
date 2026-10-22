<?php

declare(strict_types=1);

namespace Domain\Assessment\Actions;

use Domain\Assessment\Data\RetryGradingData;
use Domain\Assessment\Exceptions\GradingNotRetryable;
use Domain\Assessment\Jobs\GradeEssayJob;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Assessment\States\Failed;
use Illuminate\Support\Facades\DB;

/**
 * "Chấm lại" (SPEC US-40 AC4): grades a failed essay again, without writing it again.
 */
final class RetryGrading
{
    /**
     * @throws GradingNotRetryable
     */
    public function execute(RetryGradingData $data): WritingSubmission
    {
        return DB::transaction(function () use ($data): WritingSubmission {
            $submission = WritingSubmission::query()->ownedBy($data->learnerId)->lockForUpdate()->findOrFail($data->submissionId);
            if (! $submission->state instanceof Failed) {
                throw GradingNotRetryable::forSubmission($submission->id);
            }

            $submission->startGrading();
            GradeEssayJob::dispatch($submission->id);

            return $submission;
        });
    }
}
