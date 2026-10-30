<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Models\Exam;

/** SPEC US-22 AC2: puts an archived exam back in the library. */
final class RestoreExam
{
    public function execute(int $learnerId, int $examId): Exam
    {
        $exam = Exam::query()->ownedBy($learnerId)->findOrFail($examId);

        $exam->restore();
        $exam->save();

        return $exam;
    }
}
