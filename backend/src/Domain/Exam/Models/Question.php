<?php

declare(strict_types=1);

namespace Domain\Exam\Models;

use Database\Factories\Exam\QuestionFactory;
use Domain\Exam\QueryBuilders\QuestionQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One numbered question; its type comes from its group.
 *
 * @property-read int $id
 * @property int $question_group_id
 * @property int $learner_id
 * @property int $number
 * @property string|null $prompt
 * @property list<array{label: string, text: string}>|null $options
 * @property array{accepted: list<string>}|null $answer_key
 * @property-read Carbon|null $created_at
 * @property-read Carbon|null $updated_at
 * @property-read QuestionGroup $group
 */
#[Fillable(['question_group_id', 'learner_id', 'number', 'prompt', 'options', 'answer_key'])]
#[UseEloquentBuilder(QuestionQueryBuilder::class)]
final class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    protected static function newFactory(): QuestionFactory
    {
        return QuestionFactory::new();
    }

    /**
     * @return BelongsTo<QuestionGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(QuestionGroup::class, 'question_group_id');
    }

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            // Replaced by the AnswerKey value object cast in M1-02.
            'answer_key' => 'array',
            'options' => 'array',
        ];
    }
}
