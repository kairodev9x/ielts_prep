<?php

declare(strict_types=1);

namespace Domain\Exam\QueryBuilders;

use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<Question>
 */
final class QuestionQueryBuilder extends Builder
{
    use OwnedByLearner;

    /**
     * Questions anywhere in the version, through their group and section.
     */
    public function inVersion(int $examVersionId): static
    {
        return $this->whereIn(
            $this->qualifyColumn('question_group_id'),
            QuestionGroup::query()
                ->select('id')
                ->whereIn('section_id', Section::query()->select('id')->where('exam_version_id', $examVersionId)),
        );
    }
}
