<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Data\AddQuestionData;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Exceptions\TooManyQuestions;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\QuestionGroup;
use Illuminate\Support\Facades\DB;

/**
 * SPEC US-12 AC7: appends a blank question (no answer yet) to a group of a draft, then
 * renumbers the whole version (ADR-0019).
 */
final class AddQuestion
{
    /**
     * @throws ExamVersionAlreadyPublished
     * @throws TooManyQuestions
     */
    public function execute(AddQuestionData $data): ExamVersion
    {
        return DB::transaction(function () use ($data): ExamVersion {
            $group = QuestionGroup::query()->ownedBy($data->learnerId)->with('section')->findOrFail($data->questionGroupId);

            $version = ExamVersion::query()->lockForUpdate()->findOrFail($group->section->exam_version_id);
            $version->ensureIsDraft();
            $version->ensureRoomFor(1);

            $group->questions()->create(['learner_id' => $data->learnerId, 'number' => $group->nextQuestionNumber()]);

            $version->renumberQuestions();

            return $version;
        });
    }
}
