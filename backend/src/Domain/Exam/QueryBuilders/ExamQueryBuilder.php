<?php

declare(strict_types=1);

namespace Domain\Exam\QueryBuilders;

use Domain\Exam\Models\Exam;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<Exam>
 */
final class ExamQueryBuilder extends Builder
{
    use OwnedByLearner;
}
