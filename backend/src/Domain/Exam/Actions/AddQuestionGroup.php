<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Data\AddQuestionGroupData;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Exceptions\TooManyQuestions;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;
use Illuminate\Support\Facades\DB;

/**
 * SPEC US-12 AC7: appends a group of blank questions (no answer yet) to a passage of a
 * draft, then renumbers the whole version (ADR-0019).
 */
final class AddQuestionGroup
{
    /**
     * @throws ExamVersionAlreadyPublished
     * @throws TooManyQuestions
     */
    public function execute(AddQuestionGroupData $data): ExamVersion
    {
        return DB::transaction(function () use ($data): ExamVersion {
            $section = Section::query()->ownedBy($data->learnerId)->findOrFail($data->sectionId);

            $version = ExamVersion::query()->lockForUpdate()->findOrFail($section->exam_version_id);
            $version->ensureIsDraft();
            $version->ensureRoomFor($data->questionCount);

            $group = $section->groups()->create([
                'learner_id' => $data->learnerId,
                'position' => $section->nextGroupPosition(),
                'question_type' => $data->questionType,
                'instruction' => $data->instruction,
                'options' => null,
            ]);

            // Numbered within the group for now; renumbering gives them their place in the test.
            for ($number = 1; $number <= $data->questionCount; $number++) {
                $group->questions()->create(['learner_id' => $data->learnerId, 'number' => $number]);
            }

            $version->renumberQuestions();

            return $version;
        });
    }
}
