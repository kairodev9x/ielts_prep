<?php

declare(strict_types=1);

namespace Domain\Import\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Extracts an uploaded PDF into an exam draft on the `ai` queue. Carries only the id.
 */
final class ExtractExamJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $importJobId)
    {
        $this->onQueue('ai');
        $this->afterCommit();
    }

    public function handle(): void
    {
        // RunExtraction is wired in M2-04 (PLAN).
    }
}
