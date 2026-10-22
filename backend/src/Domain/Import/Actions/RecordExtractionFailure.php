<?php

declare(strict_types=1);

namespace Domain\Import\Actions;

use Domain\Import\Enums\ImportFailure;
use Domain\Import\Events\ExtractionFailed;
use Domain\Import\Models\ImportJob;
use Domain\Import\States\Extracting;
use Illuminate\Support\Facades\DB;

/**
 * Ends an extraction as Failed with a reason the learner can see; they may retry.
 */
final class RecordExtractionFailure
{
    public function execute(int $importJobId, ImportFailure $failure, string $reason): void
    {
        DB::transaction(function () use ($importJobId, $failure, $reason): void {
            $importJob = ImportJob::query()->lockForUpdate()->findOrFail($importJobId);

            // A late call (e.g. the queue giving up after the job already ended) changes nothing.
            if (! $importJob->state instanceof Extracting) {
                return;
            }

            $importJob->markAsFailed($failure, $reason);

            event(new ExtractionFailed(
                learnerId: $importJob->learner_id,
                importJobId: $importJob->id,
                failureCode: $failure->value,
            ));
        });
    }
}
