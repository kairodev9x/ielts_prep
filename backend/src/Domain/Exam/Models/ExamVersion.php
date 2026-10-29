<?php

declare(strict_types=1);

namespace Domain\Exam\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Exam\ExamVersionFactory;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Exceptions\ExamVersionNotPublishable;
use Domain\Exam\Exceptions\TooManyQuestions;
use Domain\Exam\QueryBuilders\ExamVersionQueryBuilder;
use Domain\Exam\States\Draft;
use Domain\Exam\States\ExamVersionState;
use Domain\Exam\States\Published;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * The concrete content of an exam. Immutable once published (ADR-0003).
 *
 * @property-read int $id
 * @property int $exam_id
 * @property int $learner_id
 * @property int $number
 * @property ExamVersionState $state
 * @property CarbonImmutable|null $published_at
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 * @property-read Exam $exam
 * @property-read Collection<int, Section> $sections
 */
#[Fillable(['exam_id', 'learner_id', 'number', 'state', 'published_at'])]
#[UseEloquentBuilder(ExamVersionQueryBuilder::class)]
final class ExamVersion extends Model
{
    /** @use HasFactory<ExamVersionFactory> */
    use HasFactory;

    /** Every IELTS Reading and Listening test has 40 questions. */
    public const int REQUIRED_QUESTION_COUNT = 40;

    protected static function booted(): void
    {
        // A published version is frozen (ADR-0003), whatever code path tries to save it.
        self::updating(function (ExamVersion $version): void {
            if ($version->getOriginal('state') instanceof Published) {
                throw ExamVersionAlreadyPublished::forVersion($version->id);
            }
        });
    }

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

    /**
     * Only a Draft may change; its sections, groups and questions included.
     *
     * @throws ExamVersionAlreadyPublished
     */
    public function ensureIsDraft(): void
    {
        if (! $this->state instanceof Draft) {
            throw ExamVersionAlreadyPublished::forVersion($this->id);
        }
    }

    /**
     * ADR-0019: a draft never grows past the questions of a real test.
     *
     * @param  int  $adding  questions about to be added, at least 1
     *
     * @throws TooManyQuestions
     */
    public function ensureRoomFor(int $adding): void
    {
        if ($adding < 1) {
            throw new InvalidArgumentException("At least one question is added, got {$adding}.");
        }

        $questionCount = Question::query()->inVersion($this->id)->count();
        if ($questionCount + $adding > self::REQUIRED_QUESTION_COUNT) {
            throw TooManyQuestions::whenAdding($questionCount, $adding, self::REQUIRED_QUESTION_COUNT);
        }
    }

    /**
     * ADR-0019: numbers the questions 1..N by passage, group and their order in the
     * group. Saves only the questions whose number changes.
     *
     * @throws ExamVersionAlreadyPublished
     */
    public function renumberQuestions(): void
    {
        $this->ensureIsDraft();

        $next = 1;
        foreach ($this->sections()->with('groups.questions')->get() as $section) {
            foreach ($section->groups as $group) {
                $targets = [];
                foreach ($group->questions as $question) {
                    $targets[] = [$question, $next++];
                }
                self::renumberWithinGroup($targets);
            }
        }
    }

    /**
     * Numbers are unique per group and keep their order, so questions moving up are saved
     * last first and questions moving down first first: each lands on a number nobody
     * holds at that moment.
     *
     * @param  list<array{Question, int}>  $targets  the group's questions in order, with their new number
     */
    private static function renumberWithinGroup(array $targets): void
    {
        $up = array_filter($targets, fn (array $target): bool => $target[1] > $target[0]->number);
        $down = array_filter($targets, fn (array $target): bool => $target[1] < $target[0]->number);

        foreach ([...array_reverse($up), ...$down] as [$question, $number]) {
            $question->number = $number;
            $question->save();
        }
    }

    /**
     * @throws ExamVersionAlreadyPublished when any of the given versions is published
     */
    public static function ensureAllDraft(ExamVersionQueryBuilder $versions): void
    {
        $published = $versions->published()->first(['id']);

        if ($published !== null) {
            throw ExamVersionAlreadyPublished::forVersion($published->id);
        }
    }

    /**
     * Freezes a complete draft (SPEC US-12 AC5, AC8): exactly 40 questions, every one with
     * an answer, and no passage or group left without questions.
     *
     * @throws ExamVersionAlreadyPublished
     * @throws ExamVersionNotPublishable listing every problem found
     */
    public function publish(): void
    {
        $this->ensureIsDraft();

        $questionCount = 0;
        $questionsWithoutAnswer = [];
        $emptyPassages = [];
        $emptyGroups = [];

        foreach ($this->sections()->with('groups.questions')->get() as $section) {
            $inSection = 0;
            foreach ($section->groups as $group) {
                if ($group->questions->isEmpty()) {
                    $emptyGroups[] = ['passage' => $section->position, 'group' => $group->position];
                }
                foreach ($group->questions as $question) {
                    $inSection++;
                    if ($question->answer_key === null) {
                        $questionsWithoutAnswer[] = $question->number;
                    }
                }
            }
            if ($inSection === 0) {
                $emptyPassages[] = $section->position;
            }
            $questionCount += $inSection;
        }
        sort($questionsWithoutAnswer);

        if ($questionCount !== self::REQUIRED_QUESTION_COUNT || $questionsWithoutAnswer !== [] || $emptyPassages !== [] || $emptyGroups !== []) {
            throw ExamVersionNotPublishable::because(
                questionCount: $questionCount,
                requiredQuestionCount: self::REQUIRED_QUESTION_COUNT,
                questionsWithoutAnswer: $questionsWithoutAnswer,
                emptyPassages: $emptyPassages,
                emptyGroups: $emptyGroups,
            );
        }

        $this->state = $this->state->transitionTo(Published::class);
        $this->published_at = CarbonImmutable::now();
        $this->save();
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
