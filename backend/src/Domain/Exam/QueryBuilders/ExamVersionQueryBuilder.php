<?php

declare(strict_types=1);

namespace Domain\Exam\QueryBuilders;

use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Exam\States\Draft;
use Domain\Exam\States\Published;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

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
