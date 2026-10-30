<?php

declare(strict_types=1);

namespace Domain\Exam\Readers;

use Domain\Exam\Data\ExamVersionLabel;
use Domain\Exam\Data\SectionLabel;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;

/**
 * Names versions by id for a list the App builds from another domain (CONVENTIONS
 * §Readers), e.g. S-32. Archived exams are named too: their history stays (ADR-0021).
 */
final class ExamVersionLabelReader
{
    /**
     * @param  list<int>  $examVersionIds
     * @return array<int, ExamVersionLabel> by version id; a version the learner does not own is absent
     */
    public function read(int $learnerId, array $examVersionIds): array
    {
        $labels = [];
        $versions = ExamVersion::query()->ownedBy($learnerId)->whereKey($examVersionIds)->with('exam', 'sections')->get();

        foreach ($versions as $version) {
            $labels[$version->id] = new ExamVersionLabel(
                examVersionId: $version->id,
                examId: $version->exam_id,
                examTitle: $version->exam->title,
                sections: $version->sections->mapWithKeys(fn (Section $section): array => [
                    $section->id => new SectionLabel($section->position, $section->title),
                ])->all(),
            );
        }

        return $labels;
    }
}
