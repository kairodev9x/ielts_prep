<?php

declare(strict_types=1);

namespace Domain\Practice\Actions;

use Domain\Exam\Contracts\PublishedExamReader;
use Domain\Practice\Data\AttemptSheet;
use Domain\Practice\Data\OpenAttemptData;
use Domain\Practice\Models\Attempt;

/**
 * Opens an attempt to show it. A Test attempt whose time ran out while the learner
 * was away is submitted first (ADR-0007), so the screen sends them to the result.
 */
final class OpenAttempt
{
    public function __construct(
        private readonly PublishedExamReader $exams,
        private readonly SubmitOverdueAttempt $submitOverdueAttempt,
    ) {}

    public function execute(OpenAttemptData $data): AttemptSheet
    {
        $attempt = Attempt::query()->ownedBy($data->learnerId)->findOrFail($data->attemptId);
        $this->submitOverdueAttempt->execute($attempt->id);

        $attempt = Attempt::query()->with('answers')->findOrFail($attempt->id);

        return new AttemptSheet($attempt, $this->exams->read($data->learnerId, $attempt->exam_version_id));
    }
}
