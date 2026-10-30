<?php

declare(strict_types=1);

namespace Domain\Import\Actions;

use Domain\Import\Models\ImportJob;
use Domain\Import\Models\SourceDocument;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Support\Facades\DB;

/**
 * Deletes every import of a learner whose account is deleted (ADR-0020). The PDFs go
 * only once the surrounding transaction commits, so a rollback leaves them in place.
 */
final class EraseImportsOf
{
    public function __construct(private readonly Filesystems $filesystems) {}

    public function execute(int $learnerId): void
    {
        DB::transaction(function () use ($learnerId): void {
            $documents = SourceDocument::query()->ownedBy($learnerId)->get();

            // Source documents follow their import job (cascade).
            ImportJob::query()->ownedBy($learnerId)->delete();

            DB::afterCommit(function () use ($documents): void {
                foreach ($documents as $document) {
                    $this->filesystems->disk($document->disk)->delete($document->path);
                }
            });
        });
    }
}
