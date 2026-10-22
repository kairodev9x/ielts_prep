<?php

declare(strict_types=1);

namespace Domain\Assessment\Jobs;

use Domain\Assessment\Actions\GradeEssay;
use Domain\Assessment\Actions\RecordGradingFailure;
use Domain\Assessment\Enums\GradingFailure;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Grades an essay on the `ai` queue. Carries only the id; GradeEssay does the work and is
 * safe to run again.
 */
final class GradeEssayJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Seconds; keep below the database queue's retry_after (config/queue.php). */
    public int $timeout = 300;

    public function __construct(public readonly int $submissionId)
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

    public function handle(GradeEssay $gradeEssay): void
    {
        $gradeEssay->execute($this->submissionId);
    }

    /**
     * Every attempt failed: the learner sees the grading as failed and can retry it.
     */
    public function failed(?Throwable $exception): void
    {
        app(RecordGradingFailure::class)->execute(
            $this->submissionId,
            GradingFailure::GradingError,
            'The grading could not be completed: '.($exception?->getMessage() ?? 'unknown error.'),
        );
    }
}
