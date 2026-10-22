<?php

declare(strict_types=1);

namespace Domain\Practice\QueryBuilders;

use Domain\Practice\Models\AttemptAnswer;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<AttemptAnswer>
 */
final class AttemptAnswerQueryBuilder extends Builder
{
    use OwnedByLearner;
}
