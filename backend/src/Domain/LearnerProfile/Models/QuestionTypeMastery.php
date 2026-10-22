<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Models;

use Carbon\CarbonImmutable;
use Database\Factories\LearnerProfile\QuestionTypeMasteryFactory;
use Domain\LearnerProfile\QueryBuilders\QuestionTypeMasteryQueryBuilder;
use Domain\LearnerProfile\ValueObjects\Mastery;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The learner's current mastery of one question type (GLOSSARY: QuestionTypeMastery).
 *
 * @property-read int $id
 * @property int $learner_id
 * @property QuestionType $question_type
 * @property float $mastery share of right answers, 0–1
 * @property int $sample_size
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 */
#[Fillable(['learner_id', 'question_type', 'mastery', 'sample_size'])]
#[UseEloquentBuilder(QuestionTypeMasteryQueryBuilder::class)]
final class QuestionTypeMastery extends Model
{
    /** @use HasFactory<QuestionTypeMasteryFactory> */
    use HasFactory;

    protected static function newFactory(): QuestionTypeMasteryFactory
    {
        return QuestionTypeMasteryFactory::new();
    }

    public function toMastery(): Mastery
    {
        return new Mastery($this->mastery, $this->sample_size);
    }

    protected function casts(): array
    {
        return [
            'question_type' => QuestionType::class,
            'mastery' => 'float',
            'sample_size' => 'integer',
        ];
    }
}
