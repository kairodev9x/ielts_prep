<?php

declare(strict_types=1);

namespace Domain\Import\Actions;

use Domain\Import\Data\RetryImportData;
use Domain\Import\Exceptions\ImportNotRetryable;
use Domain\Import\Jobs\ExtractExamJob;
use Domain\Import\Models\ImportJob;
use Domain\Import\States\Failed;
use Illuminate\Support\Facades\DB;

/**
 * Runs a failed import again from the stored PDF, without a new upload (SPEC US-11 AC3).
 */
final class RetryImport
{
    /**
     * @throws ImportNotRetryable
     */
    public function execute(RetryImportData $data): ImportJob
    {
        return DB::transaction(function () use ($data): ImportJob {
            $importJob = ImportJob::query()->ownedBy($data->learnerId)->lockForUpdate()->findOrFail($data->importJobId);

            if (! $importJob->state instanceof Failed) {
                throw ImportNotRetryable::forImport($importJob->id);
            }

            $importJob->startExtraction();
            ExtractExamJob::dispatch($importJob->id);

            return $importJob;
        });
    }
}
