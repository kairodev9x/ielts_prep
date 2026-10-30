<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Data\RenameExamData;
use Domain\Exam\Exceptions\InvalidExamTitle;
use Domain\Exam\Models\Exam;

/**
 * SPEC US-21: the title belongs to the exam, not to a version's content, so a published
 * exam can be renamed without a new version (ADR-0003 is about content).
 */
final class RenameExam
{
    /**
     * @throws InvalidExamTitle
     */
    public function execute(RenameExamData $data): Exam
    {
        $exam = Exam::query()->ownedBy($data->learnerId)->findOrFail($data->examId);

        $exam->rename($data->title);
        $exam->save();

        return $exam;
    }
}
