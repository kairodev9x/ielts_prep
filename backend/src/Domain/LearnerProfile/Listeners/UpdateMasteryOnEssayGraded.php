<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Listeners;

use Domain\Assessment\Events\EssayGraded;
use Domain\LearnerProfile\Actions\RecordEssayOutcome;
use Domain\LearnerProfile\Data\RecordEssayOutcomeData;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Assessment reports a graded essay; LearnerProfile updates itself (ADR-0011). Queued;
 * safe to run twice.
 */
final class UpdateMasteryOnEssayGraded implements ShouldQueue
{
    public string $queue = 'default';

    public int $tries = 3;

    public function __construct(private readonly RecordEssayOutcome $recordEssayOutcome) {}

    public function handle(EssayGraded $event): void
    {
        $this->recordEssayOutcome->execute(new RecordEssayOutcomeData(
            learnerId: $event->learnerId,
            submissionId: $event->submissionId,
            criterionBands: $event->criterionBands,
            occurredAt: $event->gradedAt,
        ));
    }
}
