<?php

declare(strict_types=1);

namespace Domain\Exam\QueryBuilders;

use Domain\Exam\Models\ExamVersion;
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
}
