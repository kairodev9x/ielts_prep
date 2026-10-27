<?php

declare(strict_types=1);

namespace Domain\Practice\Readers;

use Carbon\CarbonImmutable;
use Domain\Exam\Contracts\Exceptions\PublishedExamNotFound;
use Domain\Exam\Contracts\PublishedExamReader;
use Domain\Practice\Data\AttemptInProgress;
use Domain\Practice\Data\AttemptSheet;
use Domain\Practice\Models\Attempt;
use Domain\Practice\Models\AttemptAnswer;

/**
 * SPEC US-60 AC1: the learner's unfinished attempts, newest first. Test attempts whose
 * time is up are left out: they are being submitted, not continued.
 */
final readonly class AttemptsInProgressReader
{
    public function __construct(private PublishedExamReader $exams) {}

    /**
     * @return list<AttemptInProgress>
     */
    public function read(int $learnerId): array
    {
        $attempts = Attempt::query()
            ->ownedBy($learnerId)
            ->inProgress()
            ->with('answers')
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get()
            ->reject(fn (Attempt $attempt): bool => $attempt->isPastDeadline(CarbonImmutable::now()));

        $result = [];
        foreach ($attempts as $attempt) {
            try {
                $sheet = new AttemptSheet($attempt, $this->exams->read($learnerId, $attempt->exam_version_id));
            } catch (PublishedExamNotFound) {
                continue;
            }

            $section = $attempt->section_id === null ? null : ($sheet->sections()[0] ?? null);
            $result[] = new AttemptInProgress(
                attempt: $attempt,
                examTitle: $sheet->exam->title,
                sectionPosition: $section?->position,
                answeredCount: $attempt->answers->filter(fn (AttemptAnswer $answer): bool => $answer->answer !== null)->count(),
                questionCount: count($sheet->questions()),
            );
        }

        return $result;
    }
}
