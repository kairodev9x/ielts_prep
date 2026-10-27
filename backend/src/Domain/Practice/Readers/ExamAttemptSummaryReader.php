<?php

declare(strict_types=1);

namespace Domain\Practice\Readers;

use Carbon\CarbonImmutable;
use Domain\Practice\Data\ExamAttemptSummary;
use Domain\Practice\Models\Attempt;
use Domain\Practice\States\InProgress;
use Domain\Practice\States\Scored;

/**
 * SPEC US-20 AC1, AC3: per exam, how many attempts the learner finished, the band of the
 * latest scored Test and the attempt to continue. Practice knows exams only by their
 * version ids (ADR-0014), so the caller groups the ids and the result keeps its keys.
 */
final readonly class ExamAttemptSummaryReader
{
    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, list<int>>  $versionIdsByExam
     * @return array<TKey, ExamAttemptSummary>
     */
    public function read(int $learnerId, array $versionIdsByExam): array
    {
        $versionIds = array_merge([], ...array_values($versionIdsByExam));
        $attempts = $versionIds === []
            ? []
            : Attempt::query()->ownedBy($learnerId)->whereIn('exam_version_id', $versionIds)->orderBy('id')->get()->all();
        $now = CarbonImmutable::now();

        $summaries = [];
        foreach ($versionIdsByExam as $key => $ids) {
            $finished = 0;
            $lastTest = null;
            $toContinue = null;
            foreach ($attempts as $attempt) {
                if (! in_array($attempt->exam_version_id, $ids, true)) {
                    continue;
                }

                if ($attempt->state instanceof Scored) {
                    $finished++;
                    if ($attempt->band !== null && ($lastTest === null || self::isLater($attempt->scored_at, $lastTest->scored_at))) {
                        $lastTest = $attempt;
                    }
                } elseif ($attempt->state instanceof InProgress && ! $attempt->isPastDeadline($now)
                    && ($toContinue === null || $attempt->started_at->gte($toContinue->started_at))) {
                    $toContinue = $attempt;
                }
            }

            $summaries[$key] = new ExamAttemptSummary($finished, $lastTest?->band, $toContinue?->id);
        }

        return $summaries;
    }

    private static function isLater(?CarbonImmutable $time, ?CarbonImmutable $than): bool
    {
        return $than === null || ($time !== null && $time->gte($than));
    }
}
