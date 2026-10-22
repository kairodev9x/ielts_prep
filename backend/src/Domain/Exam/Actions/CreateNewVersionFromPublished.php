<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Data\CreateNewVersionData;
use Domain\Exam\Exceptions\ExamVersionNotPublished;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\States\Draft;
use Domain\Exam\States\Published;
use Illuminate\Support\Facades\DB;

/**
 * Starts editing a published exam (ADR-0003): copies a published version into a new
 * Draft with the next number. The published version and the attempts on it stay as
 * they are. An exam has at most one draft, so an existing draft is returned instead.
 */
final class CreateNewVersionFromPublished
{
    public function execute(CreateNewVersionData $data): ExamVersion
    {
        return DB::transaction(function () use ($data): ExamVersion {
            $source = ExamVersion::query()
                ->ownedBy($data->learnerId)
                ->with('sections.groups.questions')
                ->findOrFail($data->examVersionId);

            if (! $source->state instanceof Published) {
                throw ExamVersionNotPublished::forVersion($source->id);
            }

            // Serialises concurrent requests for the same exam.
            $exam = Exam::query()->lockForUpdate()->findOrFail($source->exam_id);

            $existingDraft = ExamVersion::query()->where('exam_id', $exam->id)->draft()->first();
            if ($existingDraft !== null) {
                return $existingDraft;
            }

            $draft = $exam->versions()->create([
                'learner_id' => $exam->learner_id,
                'number' => $exam->nextVersionNumber(),
                'state' => new Draft,
            ]);

            foreach ($source->sections as $section) {
                $sectionCopy = $section->replicate();
                $sectionCopy->exam_version_id = $draft->id;
                $sectionCopy->save();

                foreach ($section->groups as $group) {
                    $groupCopy = $group->replicate();
                    $groupCopy->section_id = $sectionCopy->id;
                    $groupCopy->save();

                    foreach ($group->questions as $question) {
                        $questionCopy = $question->replicate();
                        $questionCopy->question_group_id = $groupCopy->id;
                        $questionCopy->save();
                    }
                }
            }

            return $draft;
        });
    }
}
