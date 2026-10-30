<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Carbon\CarbonImmutable;
use Domain\Exam\Models\Exam;

/**
 * SPEC US-22: hides an exam from the library and from practice suggestions. Nothing is
 * deleted: attempts and statistics keep pointing at it (ADR-0021).
 */
final class ArchiveExam
{
    public function execute(int $learnerId, int $examId): Exam
    {
        $exam = Exam::query()->ownedBy($learnerId)->findOrFail($examId);

        $exam->archive(CarbonImmutable::now());
        $exam->save();

        return $exam;
    }
}
