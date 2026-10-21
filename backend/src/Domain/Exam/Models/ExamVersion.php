<?php

declare(strict_types=1);

namespace Domain\Exam\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Exam\ExamVersionFactory;
use Domain\Exam\QueryBuilders\ExamVersionQueryBuilder;
use Domain\Exam\States\ExamVersionState;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The concrete content of an exam. Immutable once published (ADR-0003).
 *
 * @property-read int $id
 * @property int $exam_id
 * @property int $learner_id
 * @property int $number
 * @property ExamVersionState $state
 * @property CarbonImmutable|null $published_at
 * @property-read Carbon|null $created_at
 * @property-read Carbon|null $updated_at
 * @property-read Exam $exam
 * @property-read Collection<int, Section> $sections
 */
#[Fillable(['exam_id', 'learner_id', 'number', 'state', 'published_at'])]
#[UseEloquentBuilder(ExamVersionQueryBuilder::class)]
final class ExamVersion extends Model
{
    /** @use HasFactory<ExamVersionFactory> */
    use HasFactory;

    protected static function newFactory(): ExamVersionFactory
    {
        return ExamVersionFactory::new();
    }

    /**
     * @return BelongsTo<Exam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * @return HasMany<Section, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('position');
    }

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'state' => ExamVersionState::class,
            'published_at' => 'immutable_datetime',
        ];
    }
}
