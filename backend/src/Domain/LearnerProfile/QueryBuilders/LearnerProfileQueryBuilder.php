<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\QueryBuilders;

use Domain\LearnerProfile\Models\LearnerProfile;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<LearnerProfile>
 */
final class LearnerProfileQueryBuilder extends Builder
{
    use OwnedByLearner;
}
