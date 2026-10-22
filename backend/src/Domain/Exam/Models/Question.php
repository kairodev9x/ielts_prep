<?php

declare(strict_types=1);

namespace Domain\Exam\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Exam\QuestionFactory;
use Domain\Exam\Models\Concerns\GuardsPublishedVersion;
use Domain\Exam\QueryBuilders\ExamVersionQueryBuilder;
use Domain\Exam\QueryBuilders\QuestionQueryBuilder;
use Domain\Shared\ValueObjects\AnswerKey;
use Domain\Shared\ValueObjects\Casts\AnswerKeyCast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One numbered question; its type comes from its group.
 *
 * @property-read int $id
 * @property int $question_group_id
 * @property int $learner_id
 * @property int $number
 * @property string|null $prompt
 * @property list<array{label: string, text: string}>|null $options
 * @property AnswerKey|null $answer_key
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 * @property-read QuestionGroup $group
 */
#[Fillable(['question_group_id', 'learner_id', 'number', 'prompt', 'options', 'answer_key'])]
#[UseEloquentBuilder(QuestionQueryBuilder::class)]
final class Question extends Model
{
    use GuardsPublishedVersion;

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

    protected function versionsTouchedBySave(): ExamVersionQueryBuilder
    {
        return ExamVersion::query()->containingQuestionGroups($this->currentAndOriginalKeys('question_group_id'));
    }

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'answer_key' => AnswerKeyCast::class,
            'options' => 'array',
        ];
    }
}
