<?php

declare(strict_types=1);

namespace Domain\Exam\Readers;

use Domain\Exam\Contracts\Data\PassageQuestion;
use Domain\Exam\Contracts\Data\PublishedPassage;
use Domain\Exam\Contracts\PublishedPassageCatalog;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;
use Domain\Shared\Enums\Skill;

final class EloquentPublishedPassageCatalog implements PublishedPassageCatalog
{
    public function forLearner(int $learnerId): array
    {
        $versions = ExamVersion::query()
            ->ownedBy($learnerId)
            ->latestPublished()
            ->ofSkill(Skill::Reading)
            ->with('exam', 'sections.groups.questions')
            ->orderBy('id')
            ->get();

        $passages = [];
        foreach ($versions as $version) {
            foreach ($version->sections as $section) {
                $passages[] = new PublishedPassage(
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
     * @return list<PassageQuestion>
     */
    private static function questionsOf(Section $section): array
    {
        $questions = [];
        foreach ($section->groups as $group) {
            foreach ($group->questions as $question) {
                $questions[] = new PassageQuestion($question->id, $group->question_type);
            }
        }

        return $questions;
    }
}
