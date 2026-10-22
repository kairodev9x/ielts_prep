<?php

declare(strict_types=1);

namespace Domain\Practice\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Practice\AttemptAnswerFactory;
use Domain\Practice\QueryBuilders\AttemptAnswerQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What the learner answered for one question of an attempt; autosave overwrites it.
 *
 * @property-read int $id
 * @property int $attempt_id
 * @property int $learner_id
 * @property int $question_id Exam domain id (ADR-0014)
 * @property string|null $answer as typed or chosen; null when cleared
 * @property bool|null $is_correct set when the attempt is scored
 * @property-read CarbonImmutable|null $created_at first saved
 * @property-read CarbonImmutable|null $updated_at last saved
 * @property-read Attempt $attempt
 */
#[Fillable(['attempt_id', 'learner_id', 'question_id', 'answer', 'is_correct'])]
#[UseEloquentBuilder(AttemptAnswerQueryBuilder::class)]
final class AttemptAnswer extends Model
{
    /** @use HasFactory<AttemptAnswerFactory> */
    use HasFactory;

    protected static function newFactory(): AttemptAnswerFactory
    {
        return AttemptAnswerFactory::new();
    }

    /**
     * @return BelongsTo<Attempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }

    protected function casts(): array
    {
        return [
            'question_id' => 'integer',
            'is_correct' => 'boolean',
        ];
    }
}
