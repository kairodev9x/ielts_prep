<?php

declare(strict_types=1);

namespace Domain\Exam\QueryBuilders;

use Domain\Exam\Models\Section;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<Section>
 */
final class SectionQueryBuilder extends Builder
{
    use OwnedByLearner;
}
