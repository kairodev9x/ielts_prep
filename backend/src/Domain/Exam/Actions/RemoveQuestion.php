<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Data\RemoveQuestionData;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Illuminate\Support\Facades\DB;

/**
 * SPEC US-12 AC7: removes a question from a draft and renumbers the ones after it
 * (ADR-0019). Its group stays, even when left empty.
 */
final class RemoveQuestion
{
    /**
     * @throws ExamVersionAlreadyPublished
     */
    public function execute(RemoveQuestionData $data): ExamVersion
    {
        return DB::transaction(function () use ($data): ExamVersion {
            $question = Question::query()->ownedBy($data->learnerId)->with('group.section')->findOrFail($data->questionId);

            $version = ExamVersion::query()->lockForUpdate()->findOrFail($question->group->section->exam_version_id);
            $version->ensureIsDraft();

            $question->delete();
            $version->renumberQuestions();

            return $version;
        });
    }
}
