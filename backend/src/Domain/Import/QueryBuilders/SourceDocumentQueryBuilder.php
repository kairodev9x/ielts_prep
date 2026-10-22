<?php

declare(strict_types=1);

namespace Domain\Import\QueryBuilders;

use Domain\Import\Models\SourceDocument;
use Domain\Shared\QueryBuilders\OwnedByLearner;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<SourceDocument>
 */
final class SourceDocumentQueryBuilder extends Builder
{
    use OwnedByLearner;
}
