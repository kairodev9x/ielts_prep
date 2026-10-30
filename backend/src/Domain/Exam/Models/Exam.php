<?php

declare(strict_types=1);

namespace Domain\Exam\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Exam\ExamFactory;
use Domain\Exam\Exceptions\InvalidExamTitle;
use Domain\Exam\QueryBuilders\ExamQueryBuilder;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\Skill;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An exam in the learner's own library; its content lives in versions.
 *
 * @property-read int $id
 * @property int $learner_id
 * @property string $title
 * @property Module $module
 * @property Skill $skill
 * @property CarbonImmutable|null $archived_at hidden from the library (ADR-0021)
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 * @property-read Collection<int, ExamVersion> $versions
 */
#[Fillable(['learner_id', 'title', 'module', 'skill'])]
#[UseEloquentBuilder(ExamQueryBuilder::class)]
final class Exam extends Model
{
    /** @use HasFactory<ExamFactory> */
    use HasFactory;

    protected static function newFactory(): ExamFactory
    {
        return ExamFactory::new();
    }

    /**
     * @return HasMany<ExamVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ExamVersion::class)->orderBy('number');
    }

    /**
     * Ids of every version, oldest first: other domains reference versions, not exams.
     *
     * @return list<int>
     */
    public function versionIds(): array
    {
        return array_values($this->versions->map(fn (ExamVersion $version): int => $version->id)->all());
    }

    /**
     * @throws InvalidExamTitle
     */
    public function rename(string $title): void
    {
        if (trim($title) === '') {
            throw InvalidExamTitle::blank();
        }

        $this->title = trim($title);
    }

    /** Hides the exam from the library; archiving it again keeps the first date. */
    public function archive(CarbonImmutable $now): void
    {
        $this->archived_at ??= $now;
    }

    public function restore(): void
    {
        $this->archived_at = null;
    }

    public function nextVersionNumber(): int
    {
        return ($this->versions()->reorder('number', 'desc')->first()->number ?? 0) + 1;
    }

    protected function casts(): array
    {
        return [
            'module' => Module::class,
            'skill' => Skill::class,
            'archived_at' => 'immutable_datetime',
        ];
    }
}
