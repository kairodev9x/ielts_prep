<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Listeners;

use Domain\LearnerProfile\Actions\RecordAttemptOutcomes;
use Domain\LearnerProfile\Data\RecordAttemptOutcomesData;
use Domain\Practice\Events\AttemptScored;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Practice reports a scored attempt; LearnerProfile updates itself (ADR-0011). Queued
 * so scoring never waits for statistics; safe to run twice.
 */
final class UpdateMasteryOnAttemptScored implements ShouldQueue
{
    public string $queue = 'default';

    public int $tries = 3;

    public function __construct(private readonly RecordAttemptOutcomes $recordAttemptOutcomes) {}

    public function handle(AttemptScored $event): void
    {
        $this->recordAttemptOutcomes->execute(new RecordAttemptOutcomesData(
            learnerId: $event->learnerId,
            attemptId: $event->attemptId,
            results: $event->results,
            occurredAt: $event->scoredAt,
        ));
    }
}
