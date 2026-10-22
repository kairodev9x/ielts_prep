<?php

declare(strict_types=1);

namespace Domain\Import\Jobs;

use Domain\Import\Actions\RecordExtractionFailure;
use Domain\Import\Actions\RunExtraction;
use Domain\Import\Enums\ImportFailure;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Extracts an uploaded PDF into an exam draft on the `ai` queue. Carries only the id;
 * RunExtraction does the work and is safe to run again.
 */
final class ExtractExamJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Seconds; keep below the database queue's retry_after (config/queue.php). */
    public int $timeout = 600;

    public function __construct(public readonly int $importJobId)
    {
        $this->onQueue('ai');
        $this->afterCommit();
    }

    /**
     * Seconds to wait before each retry of a temporary failure (network, AI overloaded).
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(RunExtraction $runExtraction): void
    {
        $runExtraction->execute($this->importJobId);
    }

    /**
     * Every attempt failed: the learner sees the import as failed and can retry it.
     */
    public function failed(?Throwable $exception): void
    {
        app(RecordExtractionFailure::class)->execute(
            $this->importJobId,
            ImportFailure::ExtractionError,
            'The extraction could not be completed: '.($exception?->getMessage() ?? 'unknown error.'),
        );
    }
}
