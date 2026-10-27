<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Models;

use Carbon\CarbonImmutable;
use Domain\LearnerProfile\QueryBuilders\CriterionOutcomeQueryBuilder;
use Domain\Shared\Enums\WritingCriterion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;

/**
 * The band one graded essay got on one criterion, as LearnerProfile remembers it (ADR-0011).
 *
 * @property-read int $id
 * @property int $learner_id
 * @property int $submission_id Assessment domain id (ADR-0014)
 * @property WritingCriterion $criterion
 * @property float $band
 * @property CarbonImmutable $occurred_at when the essay was graded
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 */
#[Fillable(['learner_id', 'submission_id', 'criterion', 'band', 'occurred_at'])]
#[UseEloquentBuilder(CriterionOutcomeQueryBuilder::class)]
final class CriterionOutcome extends Model
{
    protected function casts(): array
    {
        return [
            'submission_id' => 'integer',
            'criterion' => WritingCriterion::class,
            'band' => 'float',
            'occurred_at' => 'datetime',
        ];
    }
}
