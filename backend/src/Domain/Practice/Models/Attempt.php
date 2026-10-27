<?php

declare(strict_types=1);

namespace Domain\Practice\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Practice\AttemptFactory;
use Domain\Exam\Contracts\Data\ExamVersionSnapshot;
use Domain\Exam\Contracts\Data\QuestionGroupSnapshot;
use Domain\Exam\Contracts\Data\QuestionSnapshot;
use Domain\Practice\Enums\AttemptMode;
use Domain\Practice\Exceptions\AttemptDeadlinePassed;
use Domain\Practice\Exceptions\AttemptNotInProgress;
use Domain\Practice\QueryBuilders\AttemptQueryBuilder;
use Domain\Practice\States\AttemptState;
use Domain\Practice\States\InProgress;
use Domain\Practice\States\Scored;
use Domain\Practice\States\Submitted;
use Domain\Shared\ValueObjects\Band;
use Domain\Shared\ValueObjects\Casts\BandCast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One go at a published exam version: a single section in Practice mode, the whole
 * test under a deadline in Test mode (ADR-0007).
 *
 * @property-read int $id
 * @property int $learner_id
 * @property int $exam_version_id published version (Exam domain id, ADR-0014)
 * @property int|null $section_id the section practised (Exam domain id); null in Test mode
 * @property AttemptMode $mode
 * @property AttemptState $state
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $deadline Test mode only
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $scored_at
 * @property int|null $raw_score correct answers, once scored
 * @property int|null $question_count questions in the attempt, once scored
 * @property Band|null $band once scored, Test mode only
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 * @property-read Collection<int, AttemptAnswer> $answers
 */
#[Fillable([
    'learner_id', 'exam_version_id', 'section_id', 'mode', 'state', 'started_at', 'deadline',
    'submitted_at', 'scored_at', 'raw_score', 'question_count', 'band',
])]
#[UseEloquentBuilder(AttemptQueryBuilder::class)]
final class Attempt extends Model
{
    /** Answers this late after the deadline still count: network delay (ADR-0007). */
    public const int DEADLINE_GRACE_SECONDS = 10;

    /** @use HasFactory<AttemptFactory> */
    use HasFactory;

    protected static function newFactory(): AttemptFactory
    {
        return AttemptFactory::new();
    }

    /**
     * @return HasMany<AttemptAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class);
    }

    /**
     * The deadline plus the grace period has passed. Always false in Practice mode.
     */
    public function isPastDeadline(CarbonImmutable $now): bool
    {
        return $this->deadline !== null && $now->greaterThan($this->deadline->addSeconds(self::DEADLINE_GRACE_SECONDS));
    }

    /**
     * @throws AttemptNotInProgress
     * @throws AttemptDeadlinePassed
     */
    public function ensureAcceptsAnswers(CarbonImmutable $now): void
    {
        if (! $this->state instanceof InProgress) {
            throw AttemptNotInProgress::forAttempt($this->id);
        }

        if ($this->isPastDeadline($now)) {
            throw AttemptDeadlinePassed::forAttempt($this->id);
        }
    }

    /**
     * InProgress → Submitted: the answers are frozen.
     */
    public function submit(CarbonImmutable $now): void
    {
        $this->state = $this->state->transitionTo(Submitted::class);
        $this->submitted_at = $now;
        $this->save();
    }

    /**
     * Submitted → Scored.
     *
     * @param  Band|null  $band  Test mode only
     */
    public function markAsScored(int $rawScore, int $questionCount, ?Band $band, CarbonImmutable $now): void
    {
        $this->state = $this->state->transitionTo(Scored::class);
        $this->raw_score = $rawScore;
        $this->question_count = $questionCount;
        $this->band = $band;
        $this->scored_at = $now;
        $this->save();
    }

    /**
     * The question groups this attempt covers: its section in Practice mode, every section in Test mode.
     *
     * @return list<QuestionGroupSnapshot>
     */
    public function groupsIn(ExamVersionSnapshot $exam): array
    {
        $groups = [];
        foreach ($exam->sections as $section) {
            if ($this->section_id !== null && $section->id !== $this->section_id) {
                continue;
            }
            foreach ($section->groups as $group) {
                $groups[] = $group;
            }
        }

        return $groups;
    }

    /**
     * The questions this attempt covers, in the order of groupsIn().
     *
     * @return list<QuestionSnapshot>
     */
    public function questionsIn(ExamVersionSnapshot $exam): array
    {
        $questions = [];
        foreach ($this->groupsIn($exam) as $group) {
            foreach ($group->questions as $question) {
                $questions[] = $question;
            }
        }

        return $questions;
    }

    protected function casts(): array
    {
        return [
            'exam_version_id' => 'integer',
            'section_id' => 'integer',
            'mode' => AttemptMode::class,
            'state' => AttemptState::class,
            'started_at' => 'datetime',
            'deadline' => 'datetime',
            'submitted_at' => 'datetime',
            'scored_at' => 'datetime',
            'raw_score' => 'integer',
            'question_count' => 'integer',
            'band' => BandCast::class,
        ];
    }
}
