<?php

declare(strict_types=1);

namespace Domain\Exam\QueryBuilders;

use Domain\Exam\Models\QuestionGroup;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<QuestionGroup>
 */
final class QuestionGroupQueryBuilder extends Builder
{
    use OwnedByLearner;
}
