<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\QueryBuilders;

use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<QuestionTypeMastery>
 */
final class QuestionTypeMasteryQueryBuilder extends Builder
{
    use OwnedByLearner;
}
