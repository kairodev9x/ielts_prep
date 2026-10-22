<?php

declare(strict_types=1);

namespace Domain\Import\QueryBuilders;

use Domain\Import\Models\ImportJob;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<ImportJob>
 */
final class ImportJobQueryBuilder extends Builder
{
    use OwnedByLearner;
}
