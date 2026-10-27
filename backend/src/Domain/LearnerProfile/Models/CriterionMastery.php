<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Models;

use Carbon\CarbonImmutable;
use Database\Factories\LearnerProfile\CriterionMasteryFactory;
use Domain\LearnerProfile\QueryBuilders\CriterionMasteryQueryBuilder;
use Domain\LearnerProfile\ValueObjects\CriterionAverage;
use Domain\Shared\Enums\WritingCriterion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The learner's current mean band on one Writing criterion (GLOSSARY: CriterionMastery).
 *
 * @property-read int $id
 * @property int $learner_id
 * @property WritingCriterion $criterion
 * @property float $average_band
 * @property int $sample_size essays it rests on
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 */
#[Fillable(['learner_id', 'criterion', 'average_band', 'sample_size'])]
#[UseEloquentBuilder(CriterionMasteryQueryBuilder::class)]
final class CriterionMastery extends Model
{
    /** @use HasFactory<CriterionMasteryFactory> */
    use HasFactory;

    protected static function newFactory(): CriterionMasteryFactory
    {
        return CriterionMasteryFactory::new();
    }

    public function toAverage(): CriterionAverage
    {
        return new CriterionAverage($this->average_band, $this->sample_size);
    }

    protected function casts(): array
    {
        return [
            'criterion' => WritingCriterion::class,
            'average_band' => 'float',
            'sample_size' => 'integer',
        ];
    }
}
