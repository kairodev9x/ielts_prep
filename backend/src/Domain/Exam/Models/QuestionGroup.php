<?php

declare(strict_types=1);

namespace Domain\Exam\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Exam\QuestionGroupFactory;
use Domain\Exam\Models\Concerns\GuardsPublishedVersion;
use Domain\Exam\QueryBuilders\ExamVersionQueryBuilder;
use Domain\Exam\QueryBuilders\QuestionGroupQueryBuilder;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Consecutive questions of one type under one instruction ("Questions 1–6, TRUE/FALSE/NOT GIVEN").
 *
 * @property-read int $id
 * @property int $section_id
 * @property int $learner_id
 * @property int $position
 * @property QuestionType $question_type
 * @property string $instruction
 * @property list<array{label: string, text: string}>|null $options
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 * @property-read Section $section
 * @property-read Collection<int, Question> $questions
 */
#[Fillable(['section_id', 'learner_id', 'position', 'question_type', 'instruction', 'options'])]
#[UseEloquentBuilder(QuestionGroupQueryBuilder::class)]
final class QuestionGroup extends Model
{
    use GuardsPublishedVersion;

    /** @use HasFactory<QuestionGroupFactory> */
    use HasFactory;

    protected static function newFactory(): QuestionGroupFactory
    {
        return QuestionGroupFactory::new();
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('number');
    }

    /**
     * A number for a question added now, after the last one of the group. The version is
     * renumbered afterwards (ADR-0019).
     */
    public function nextQuestionNumber(): int
    {
        return ($this->questions()->reorder('number', 'desc')->first()->number ?? 0) + 1;
    }

    protected function versionsTouchedBySave(): ExamVersionQueryBuilder
    {
        return ExamVersion::query()->containingSections($this->currentAndOriginalKeys('section_id'));
    }

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'question_type' => QuestionType::class,
            'options' => 'array',
        ];
    }
}
