<?php

declare(strict_types=1);

namespace Domain\Exam\QueryBuilders;

use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Exam\States\Draft;
use Domain\Exam\States\Published;
use Domain\Shared\Enums\Skill;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * @extends Builder<ExamVersion>
 */
final class ExamVersionQueryBuilder extends Builder
{
    use OwnedByLearner;

    public function draft(): static
    {
        return $this->where($this->qualifyColumn('state'), Draft::name());
    }

    public function published(): static
    {
        return $this->where($this->qualifyColumn('state'), Published::name());
    }

    /**
     * Published versions that no later published version of the same exam replaces.
     */
    public function latestPublished(): static
    {
        return $this->published()->whereNotExists(
            fn (QueryBuilder $newer) => $newer
                ->from('exam_versions', 'newer')
                ->whereColumn('newer.exam_id', $this->qualifyColumn('exam_id'))
                ->whereColumn('newer.number', '>', $this->qualifyColumn('number'))
                ->where('newer.state', Published::name()),
        );
    }

    /** Versions of exams still in the library, not archived ones (ADR-0021). */
    public function ofExamsInLibrary(): static
    {
        return $this->whereIn(
            $this->qualifyColumn('exam_id'),
            Exam::query()->select('id')->notArchived(),
        );
    }

    public function ofSkill(Skill $skill): static
    {
        return $this->whereIn(
            $this->qualifyColumn('exam_id'),
            Exam::query()->select('id')->where('skill', $skill),
        );
    }

    /**
     * @param  list<int>  $sectionIds
     */
    public function containingSections(array $sectionIds): static
    {
        return $this->whereIn(
            $this->qualifyColumn('id'),
            Section::query()->select('exam_version_id')->whereKey($sectionIds),
        );
    }

    /**
     * @param  list<int>  $questionGroupIds
     */
    public function containingQuestionGroups(array $questionGroupIds): static
    {
        return $this->whereIn(
            $this->qualifyColumn('id'),
            Section::query()->select('exam_version_id')->whereIn(
                'id',
                QuestionGroup::query()->select('section_id')->whereKey($questionGroupIds),
            ),
        );
    }
}
