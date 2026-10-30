<?php

declare(strict_types=1);

namespace Domain\Import\Actions;

use Domain\Import\Data\DeleteImportData;
use Domain\Import\Exceptions\ImportNotDeletable;
use Domain\Import\Models\ImportJob;
use Domain\Import\States\Failed;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a failed import and its stored PDF (SPEC US-11 AC5). The row is locked, so a
 * retry started at the same moment either wins or sees the import gone. The file goes
 * once the deletion commits.
 */
final class DeleteImport
{
    public function __construct(private readonly Filesystems $filesystems) {}

    /**
     * @throws ImportNotDeletable
     */
    public function execute(DeleteImportData $data): void
    {
        DB::transaction(function () use ($data): void {
            $importJob = ImportJob::query()->ownedBy($data->learnerId)->lockForUpdate()->findOrFail($data->importJobId);

            if (! $importJob->state instanceof Failed) {
                throw ImportNotDeletable::forImport($importJob->id);
            }

            $document = $importJob->sourceDocument;
            // The source document follows its import job (cascade).
            $importJob->delete();

            if ($document !== null) {
                DB::afterCommit(fn (): bool => $this->filesystems->disk($document->disk)->delete($document->path));
            }
        });
    }
}
