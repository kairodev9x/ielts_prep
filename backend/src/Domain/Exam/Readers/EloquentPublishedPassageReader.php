<?php

declare(strict_types=1);

namespace Domain\Exam\Readers;

use Domain\Exam\Contracts\Data\PassageQuestionSnapshot;
use Domain\Exam\Contracts\Data\PublishedPassageSnapshot;
use Domain\Exam\Contracts\PublishedPassageReader;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;
use Domain\Shared\Enums\Skill;

/** Archived exams are left out: they are not suggested for practice (SPEC US-22 AC1). */
final class EloquentPublishedPassageReader implements PublishedPassageReader
{
    public function read(int $learnerId): array
    {
        $versions = ExamVersion::query()
            ->ownedBy($learnerId)
            ->latestPublished()
            ->ofSkill(Skill::Reading)
            ->ofExamsInLibrary()
            ->with('exam', 'sections.groups.questions')
            ->orderBy('id')
            ->get();

        $passages = [];
        foreach ($versions as $version) {
            foreach ($version->sections as $section) {
                $passages[] = new PublishedPassageSnapshot(
                    examId: $version->exam_id,
                    examTitle: $version->exam->title,
                    examVersionId: $version->id,
                    sectionId: $section->id,
                    position: $section->position,
                    title: $section->title,
                    questions: self::questionsOf($section),
                );
            }
        }

        return $passages;
    }

    /**
     * @return list<PassageQuestionSnapshot>
     */
    private static function questionsOf(Section $section): array
    {
        $questions = [];
        foreach ($section->groups as $group) {
            foreach ($group->questions as $question) {
                $questions[] = new PassageQuestionSnapshot($question->id, $group->question_type);
            }
        }

        return $questions;
    }
}
