<?php

declare(strict_types=1);

namespace Tests\Domain\Practice\Actions;

use Carbon\CarbonImmutable;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\Section;
use Domain\Practice\Actions\SaveAnswer;
use Domain\Practice\Data\SaveAnswerData;
use Domain\Practice\Exceptions\AttemptDeadlinePassed;
use Domain\Practice\Exceptions\AttemptNotInProgress;
use Domain\Practice\Exceptions\QuestionNotInAttempt;
use Domain\Practice\Models\Attempt;
use Domain\Practice\Models\AttemptAnswer;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-30 AC3, US-31 AC3, ADR-0007.
final class SaveAnswerTest extends TestCase
{
    use RefreshDatabase;

    private ExamVersion $version;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-10-22 09:00:00'));
        $this->version = ExamVersion::factory()->withReadingTest()->published()->create();
    }

    public function test_saves_an_answer(): void
    {
        $attempt = $this->timedAttempt();

        $answer = $this->save($attempt, $this->question(5), ' plastic bottles ');

        $stored = AttemptAnswer::query()->findOrFail($answer->id);
        $this->assertSame($attempt->id, $stored->attempt_id);
        $this->assertSame($attempt->learner_id, $stored->learner_id);
        $this->assertSame('plastic bottles', $stored->answer);
        $this->assertNull($stored->is_correct);
    }

    public function test_saving_again_overwrites_the_same_row(): void
    {
        $attempt = $this->timedAttempt();
        $first = $this->save($attempt, $this->question(5), 'TRUE');

        $this->travel(30)->seconds();
        $second = $this->save($attempt, $this->question(5), 'FALSE');
        $this->save($attempt, $this->question(5), 'FALSE');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, AttemptAnswer::query()->count());
        $stored = AttemptAnswer::query()->findOrFail($first->id);
        $this->assertSame('FALSE', $stored->answer);
        $this->assertEquals(CarbonImmutable::parse('2026-10-22 09:00:00'), $stored->created_at);
        $this->assertEquals(CarbonImmutable::parse('2026-10-22 09:00:30'), $stored->updated_at);
    }

    public function test_a_blank_answer_clears_it(): void
    {
        $attempt = $this->timedAttempt();
        $this->save($attempt, $this->question(5), 'TRUE');

        $answer = $this->save($attempt, $this->question(5), '   ');

        $this->assertNull(AttemptAnswer::query()->findOrFail($answer->id)->answer);
    }

    public function test_refuses_a_submitted_attempt(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->submitted()->create();

        $this->expectException(AttemptNotInProgress::class);

        $this->save($attempt, $this->question(5), 'TRUE');
    }

    public function test_accepts_answers_within_the_grace_period_after_the_deadline(): void
    {
        $attempt = $this->timedAttempt();
        $this->travelTo(CarbonImmutable::parse('2026-10-22 10:00:00')->addSeconds(Attempt::DEADLINE_GRACE_SECONDS));

        $this->save($attempt, $this->question(5), 'TRUE');

        $this->assertSame(1, AttemptAnswer::query()->count());
    }

    public function test_refuses_an_answer_after_the_deadline(): void
    {
        $attempt = $this->timedAttempt();
        $this->travelTo(CarbonImmutable::parse('2026-10-22 10:00:00')->addSeconds(Attempt::DEADLINE_GRACE_SECONDS + 1));

        try {
            $this->save($attempt, $this->question(5), 'TRUE');
            $this->fail('A late answer was saved.');
        } catch (AttemptDeadlinePassed) {
            // The attempt was submitted and scored; the late answer is not among its answers.
            $this->assertSame(0, AttemptAnswer::query()->whereNotNull('answer')->count());
        }
    }

    public function test_practice_has_no_deadline(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->practice($this->sectionId(1))->create();
        $this->travel(1)->days();

        $this->save($attempt, $this->question(5), 'TRUE');

        $this->assertSame(1, AttemptAnswer::query()->count());
    }

    public function test_practice_refuses_a_question_of_another_section(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->practice($this->sectionId(1))->create();

        $this->expectException(QuestionNotInAttempt::class);

        $this->save($attempt, $this->question(20), 'TRUE');
    }

    public function test_refuses_a_question_of_another_version(): void
    {
        $attempt = $this->timedAttempt();
        $other = ExamVersion::factory()->withReadingTest()->published()->create(['learner_id' => $this->version->learner_id]);
        $foreign = Question::query()->inVersion($other->id)->where('number', 5)->firstOrFail();

        $this->expectException(QuestionNotInAttempt::class);

        $this->save($attempt, $foreign, 'TRUE');
    }

    public function test_another_learners_attempt_is_not_found(): void
    {
        $attempt = $this->timedAttempt();

        $this->expectException(ModelNotFoundException::class);

        app(SaveAnswer::class)->execute(new SaveAnswerData(
            learnerId: $attempt->learner_id + 1,
            attemptId: $attempt->id,
            questionId: $this->question(5)->id,
            answer: 'TRUE',
        ));
    }

    private function timedAttempt(): Attempt
    {
        return Attempt::factory()->forVersion($this->version)->create([
            'started_at' => CarbonImmutable::parse('2026-10-22 09:00:00'),
            'deadline' => CarbonImmutable::parse('2026-10-22 10:00:00'),
        ]);
    }

    private function save(Attempt $attempt, Question $question, ?string $answer): AttemptAnswer
    {
        return app(SaveAnswer::class)->execute(new SaveAnswerData(
            learnerId: $attempt->learner_id,
            attemptId: $attempt->id,
            questionId: $question->id,
            answer: $answer,
        ));
    }

    private function question(int $number): Question
    {
        return Question::query()->inVersion($this->version->id)->where('number', $number)->firstOrFail();
    }

    private function sectionId(int $position): int
    {
        return Section::query()->where('exam_version_id', $this->version->id)->where('position', $position)->firstOrFail()->id;
    }
}
