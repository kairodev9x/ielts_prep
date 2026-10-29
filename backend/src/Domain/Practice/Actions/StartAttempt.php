<?php

declare(strict_types=1);

namespace Domain\Practice\Actions;

use Carbon\CarbonImmutable;
use Domain\Exam\Contracts\Data\ExamVersionSnapshot;
use Domain\Exam\Contracts\Data\SectionSnapshot;
use Domain\Exam\Contracts\Exceptions\PublishedExamNotFound;
use Domain\Exam\Contracts\PublishedExamReader;
use Domain\Practice\Data\StartAttemptData;
use Domain\Practice\Enums\AttemptMode;
use Domain\Practice\Events\AttemptStarted;
use Domain\Practice\Exceptions\InvalidAttempt;
use Domain\Practice\Models\Attempt;
use Domain\Practice\States\InProgress;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\DB;

/**
 * Starts an attempt on a published version (ADR-0007), or returns the one already in
 * progress for the same version, mode and section so the learner continues it
 * (SPEC US-20 AC3).
 */
final class StartAttempt
{
    /** Length of an IELTS Reading test. */
    public const int READING_TEST_MINUTES = 60;

    public function __construct(
        private readonly PublishedExamReader $exams,
        private readonly LockProvider $locks,
    ) {}

    /**
     * @throws PublishedExamNotFound
     * @throws InvalidAttempt
     * @throws LockTimeoutException
     */
    public function execute(StartAttemptData $data): Attempt
    {
        $this->checkScope($data, $this->exams->read($data->learnerId, $data->examVersionId));

        // Two quick clicks on "Bắt đầu" must not open two attempts.
        $lock = $this->locks->lock("start-attempt:{$data->learnerId}:{$data->examVersionId}", 10);
        $lock->block(5);

        try {
            return DB::transaction(fn (): Attempt => $this->continueOrStart($data));
        } finally {
            $lock->release();
        }
    }

    private function continueOrStart(StartAttemptData $data): Attempt
    {
        $inProgress = Attempt::query()
            ->ownedBy($data->learnerId)
            ->inProgress()
            ->where('exam_version_id', $data->examVersionId)
            ->where('mode', $data->mode)
            ->where('section_id', $data->sectionId)
            ->first();
        if ($inProgress !== null) {
            return $inProgress;
        }

        $now = CarbonImmutable::now();
        $attempt = Attempt::query()->create([
            'learner_id' => $data->learnerId,
            'exam_version_id' => $data->examVersionId,
            'section_id' => $data->sectionId,
            'mode' => $data->mode,
            'state' => new InProgress,
            'started_at' => $now,
            'deadline' => $data->mode === AttemptMode::Test ? $now->addMinutes(self::READING_TEST_MINUTES) : null,
        ]);

        event(new AttemptStarted(
            learnerId: $data->learnerId,
            attemptId: $attempt->id,
            examVersionId: $data->examVersionId,
            mode: $data->mode->value,
        ));

        return $attempt;
    }

    /**
     * @throws InvalidAttempt
     */
    private function checkScope(StartAttemptData $data, ExamVersionSnapshot $exam): void
    {
        if ($data->mode === AttemptMode::Test) {
            if ($data->sectionId !== null) {
                throw InvalidAttempt::testTakesWholeExam();
            }

            return;
        }

        if ($data->sectionId === null) {
            throw InvalidAttempt::practiceNeedsSection();
        }

        $sectionIds = array_map(fn (SectionSnapshot $section): int => $section->id, $exam->sections);
        if (! in_array($data->sectionId, $sectionIds, true)) {
            throw InvalidAttempt::sectionNotInVersion($data->sectionId, $data->examVersionId);
        }
    }
}
