<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Data\RemoveQuestionGroupData;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\QuestionGroup;
use Illuminate\Support\Facades\DB;

/**
 * SPEC US-12 AC7: removes a group and its questions from a draft, closes the gap in the
 * passage's group positions and renumbers the questions after it (ADR-0019).
 */
final class RemoveQuestionGroup
{
    /**
     * @throws ExamVersionAlreadyPublished
     */
    public function execute(RemoveQuestionGroupData $data): ExamVersion
    {
        return DB::transaction(function () use ($data): ExamVersion {
            $group = QuestionGroup::query()->ownedBy($data->learnerId)->with('section', 'questions')->findOrFail($data->questionGroupId);

            $version = ExamVersion::query()->lockForUpdate()->findOrFail($group->section->exam_version_id);
            $version->ensureIsDraft();

            foreach ($group->questions as $question) {
                $question->delete();
            }
            $group->delete();

            $group->section->compactGroupPositions();
            $version->renumberQuestions();

            return $version;
        });
    }
}
