<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\QueryBuilders;

use Domain\LearnerProfile\Models\CriterionMastery;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<CriterionMastery>
 */
final class CriterionMasteryQueryBuilder extends Builder
{
    use OwnedByLearner;
}
