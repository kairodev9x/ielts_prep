<?php

declare(strict_types=1);

namespace Domain\Exam\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Exam\SectionFactory;
use Domain\Exam\Models\Concerns\GuardsPublishedVersion;
use Domain\Exam\QueryBuilders\ExamVersionQueryBuilder;
use Domain\Exam\QueryBuilders\SectionQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Reading Passage 1–3 (later Listening Part 1–4): the passage and its question groups.
 *
 * @property-read int $id
 * @property int $exam_version_id
 * @property int $learner_id
 * @property int $position
 * @property string|null $title
 * @property string|null $passage
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 * @property-read ExamVersion $version
 * @property-read Collection<int, QuestionGroup> $groups
 */
#[Fillable(['exam_version_id', 'learner_id', 'position', 'title', 'passage'])]
#[UseEloquentBuilder(SectionQueryBuilder::class)]
final class Section extends Model
{
    use GuardsPublishedVersion;

    /** @use HasFactory<SectionFactory> */
    use HasFactory;

    protected static function newFactory(): SectionFactory
    {
        return SectionFactory::new();
    }

    /**
     * @return BelongsTo<ExamVersion, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(ExamVersion::class, 'exam_version_id');
    }

    /**
     * @return HasMany<QuestionGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(QuestionGroup::class)->orderBy('position');
    }

    /**
     * Closes the gap a removed group leaves: positions 1..n in their order. Groups only
     * move down, so saving them in order never collides with another position.
     */
    public function compactGroupPositions(): void
    {
        $position = 1;
        foreach ($this->groups()->get() as $group) {
            if ($group->position !== $position) {
                $group->position = $position;
                $group->save();
            }
            $position++;
        }
    }

    /**
     * Where a group added now goes: after the last one.
     */
    public function nextGroupPosition(): int
    {
        return ($this->groups()->reorder('position', 'desc')->first()->position ?? 0) + 1;
    }

    protected function versionsTouchedBySave(): ExamVersionQueryBuilder
    {
        return ExamVersion::query()->whereKey($this->currentAndOriginalKeys('exam_version_id'));
    }

    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }
}
