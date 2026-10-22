<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Models;

use Carbon\CarbonImmutable;
use Database\Factories\LearnerProfile\QuestionOutcomeFactory;
use Domain\LearnerProfile\QueryBuilders\QuestionOutcomeQueryBuilder;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One question of one scored attempt, as LearnerProfile remembers it (ADR-0011).
 *
 * @property-read int $id
 * @property int $learner_id
 * @property int $attempt_id Practice domain id (ADR-0014)
 * @property int $question_id Exam domain id
 * @property QuestionType $question_type
 * @property bool $is_correct
 * @property CarbonImmutable $occurred_at when the attempt was scored
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 */
#[Fillable(['learner_id', 'attempt_id', 'question_id', 'question_type', 'is_correct', 'occurred_at'])]
#[UseEloquentBuilder(QuestionOutcomeQueryBuilder::class)]
final class QuestionOutcome extends Model
{
    /** @use HasFactory<QuestionOutcomeFactory> */
    use HasFactory;

    protected static function newFactory(): QuestionOutcomeFactory
    {
        return QuestionOutcomeFactory::new();
    }

    protected function casts(): array
    {
        return [
            'attempt_id' => 'integer',
            'question_id' => 'integer',
            'question_type' => QuestionType::class,
            'is_correct' => 'boolean',
            'occurred_at' => 'datetime',
        ];
    }
}
