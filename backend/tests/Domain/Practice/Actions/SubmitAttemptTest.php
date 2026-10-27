<?php

declare(strict_types=1);

namespace Tests\Domain\Practice\Actions;

use Carbon\CarbonImmutable;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\Section;
use Domain\Practice\Actions\SaveAnswer;
use Domain\Practice\Actions\ScoreAttempt;
use Domain\Practice\Actions\SubmitAttempt;
use Domain\Practice\Data\SaveAnswerData;
use Domain\Practice\Data\SubmitAttemptData;
use Domain\Practice\Events\AttemptScored;
use Domain\Practice\Events\AttemptSubmitted;
use Domain\Practice\Exceptions\AttemptNotInProgress;
use Domain\Practice\Models\Attempt;
use Domain\Practice\Models\AttemptAnswer;
use Domain\Practice\States\Scored;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\ValueObjects\Band;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use LogicException;
use Tests\TestCase;

// SPEC US-30 AC5, US-32 AC1, ADR-0005.
final class SubmitAttemptTest extends TestCase
{
    use RefreshDatabase;

    private ExamVersion $version;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([AttemptSubmitted::class, AttemptScored::class]);
        $this->travelTo(CarbonImmutable::parse('2026-10-22 09:00:00'));
        $this->version = ExamVersion::factory()->withReadingTest()->published()->create();
    }

    public function test_scores_a_test_with_its_band(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create();
        // 30 right, 5 wrong, 5 left blank.
        for ($number = 1; $number <= 30; $number++) {
            $this->answer($attempt, $number, $this->correctAnswer($number));
        }
        for ($number = 31; $number <= 35; $number++) {
            $this->answer($attempt, $number, 'definitely wrong');
        }
        $this->travel(20)->minutes();

        $scored = $this->submit($attempt);

        $this->assertInstanceOf(Scored::class, $scored->state);
        $this->assertSame(30, $scored->raw_score);
        $this->assertSame(40, $scored->question_count);
        $this->assertEquals(new Band(7.0), $scored->band);
        $this->assertEquals(CarbonImmutable::parse('2026-10-22 09:20:00'), $scored->submitted_at);
        $this->assertEquals(CarbonImmutable::parse('2026-10-22 09:20:00'), $scored->scored_at);

        $rows = AttemptAnswer::query()->where('attempt_id', $attempt->id)->get();
        $this->assertCount(40, $rows);
        $this->assertSame(30, $rows->where('is_correct', true)->count());
        $this->assertSame(5, $rows->whereNull('answer')->count());
    }

    public function test_reports_every_question_result(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create();
        $this->answer($attempt, 1, $this->correctAnswer(1));
        $this->travel(3)->minutes();
        $this->answer($attempt, 2, 'wrong');

        $this->submit($attempt);

        Event::assertDispatched(AttemptSubmitted::class, fn (AttemptSubmitted $event): bool => $event->attemptId === $attempt->id);
        Event::assertDispatched(AttemptScored::class, function (AttemptScored $event) use ($attempt): bool {
            $byId = [];
            foreach ($event->results as $result) {
                $byId[$result->questionId] = $result;
            }
            $first = $byId[$this->question(1)->id];
            $second = $byId[$this->question(2)->id];
            $blank = $byId[$this->question(40)->id];

            return $event->attemptId === $attempt->id
                && $event->mode === 'test'
                && $event->rawScore === 1
                && $event->questionCount === 40
                && $event->band === '2.0'
                && count($event->results) === 40
                && $first->isCorrect && $first->questionType === QuestionType::TrueFalseNotGiven
                && $first->answeredAt?->equalTo(CarbonImmutable::parse('2026-10-22 09:00:00')) === true
                && ! $second->isCorrect && $second->answeredAt?->equalTo(CarbonImmutable::parse('2026-10-22 09:03:00')) === true
                && ! $blank->isCorrect && $blank->answeredAt === null;
        });
    }

    public function test_marks_answers_ignoring_case_and_spaces(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create();
        $this->answer($attempt, 8, '  '.mb_strtoupper($this->correctAnswer(8)).' ');

        $this->submit($attempt);

        $this->assertTrue(AttemptAnswer::query()->where('attempt_id', $attempt->id)->where('question_id', $this->question(8)->id)->sole()->is_correct);
    }

    public function test_choose_two_letters_count_in_either_order(): void
    {
        // Questions 20–21 are the "Choose TWO" pair of passage 2.
        $attempt = Attempt::factory()->forVersion($this->version)->create();
        $this->answer($attempt, 20, $this->correctAnswer(21));
        $this->answer($attempt, 21, $this->correctAnswer(20));

        $scored = $this->submit($attempt);

        $this->assertSame(2, $scored->raw_score);
        $this->assertSame(2, AttemptAnswer::query()->where('attempt_id', $attempt->id)->where('is_correct', true)->count());
    }

    public function test_general_training_uses_its_own_table(): void
    {
        $this->version->exam->update(['module' => Module::GeneralTraining]);
        $attempt = Attempt::factory()->forVersion($this->version)->create();
        for ($number = 1; $number <= 30; $number++) {
            $this->answer($attempt, $number, $this->correctAnswer($number));
        }

        $this->assertEquals(new Band(6.0), $this->submit($attempt)->band);
    }

    public function test_practice_scores_its_section_without_a_band(): void
    {
        $section = Section::query()->where('exam_version_id', $this->version->id)->where('position', 1)->firstOrFail();
        $attempt = Attempt::factory()->forVersion($this->version)->practice($section->id)->create();
        $this->answer($attempt, 1, $this->correctAnswer(1));
        $this->answer($attempt, 2, $this->correctAnswer(2));

        $scored = $this->submit($attempt);

        $this->assertSame(2, $scored->raw_score);
        $this->assertSame(13, $scored->question_count);
        $this->assertNull($scored->band);
        $this->assertSame(13, AttemptAnswer::query()->where('attempt_id', $attempt->id)->count());
    }

    public function test_no_answer_is_saved_after_submitting(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create();
        $this->submit($attempt);

        $this->expectException(AttemptNotInProgress::class);

        $this->answer($attempt, 1, 'TRUE');
    }

    public function test_submitting_twice_returns_the_scored_attempt_unchanged(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create();
        $this->answer($attempt, 1, $this->correctAnswer(1));
        $first = $this->submit($attempt);
        $this->travel(1)->minutes();

        $second = $this->submit($attempt);

        $this->assertEquals($first->scored_at, $second->scored_at);
        $this->assertSame(1, $second->raw_score);
        Event::assertDispatchedTimes(AttemptScored::class, 1);
    }

    public function test_another_learners_attempt_is_not_found(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create();

        $this->expectException(ModelNotFoundException::class);

        app(SubmitAttempt::class)->execute(new SubmitAttemptData(learnerId: $attempt->learner_id + 1, attemptId: $attempt->id));
    }

    public function test_an_attempt_in_progress_cannot_be_scored(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create();

        $this->expectException(LogicException::class);

        app(ScoreAttempt::class)->execute($attempt->id);
    }

    private function submit(Attempt $attempt): Attempt
    {
        return app(SubmitAttempt::class)->execute(new SubmitAttemptData(learnerId: $attempt->learner_id, attemptId: $attempt->id));
    }

    private function answer(Attempt $attempt, int $number, string $answer): void
    {
        app(SaveAnswer::class)->execute(new SaveAnswerData(
            learnerId: $attempt->learner_id,
            attemptId: $attempt->id,
            questionId: $this->question($number)->id,
            answer: $answer,
        ));
    }

    private function correctAnswer(int $number): string
    {
        $answerKey = $this->question($number)->answer_key;
        $this->assertNotNull($answerKey);

        return $answerKey->accepted[0];
    }

    private function question(int $number): Question
    {
        return Question::query()->inVersion($this->version->id)->where('number', $number)->firstOrFail();
    }
}
