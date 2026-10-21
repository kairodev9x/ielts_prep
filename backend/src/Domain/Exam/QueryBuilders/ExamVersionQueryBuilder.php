<?php

declare(strict_types=1);

namespace Domain\Exam\QueryBuilders;

use Domain\Exam\Models\ExamVersion;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<ExamVersion>
 */
final class ExamVersionQueryBuilder extends Builder
{
    use OwnedByLearner;
}
