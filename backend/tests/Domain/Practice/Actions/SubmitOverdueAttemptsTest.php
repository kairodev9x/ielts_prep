<?php

declare(strict_types=1);

namespace Tests\Domain\Practice\Actions;

use Carbon\CarbonImmutable;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\Section;
use Domain\Practice\Actions\SaveAnswer;
use Domain\Practice\Actions\SubmitOverdueAttempts;
use Domain\Practice\Data\SaveAnswerData;
use Domain\Practice\Exceptions\AttemptDeadlinePassed;
use Domain\Practice\Models\Attempt;
use Domain\Practice\Models\AttemptAnswer;
use Domain\Practice\States\InProgress;
use Domain\Practice\States\Scored;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

// SPEC US-31 AC3, ADR-0007.
final class SubmitOverdueAttemptsTest extends TestCase
{
    use RefreshDatabase;

    private ExamVersion $version;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-10-22 09:00:00'));
        $this->version = ExamVersion::factory()->withReadingTest()->published()->create();
    }

    public function test_submits_and_scores_test_attempts_past_their_deadline(): void
    {
        $overdue = $this->timedAttempt('2026-10-22 08:30:00');
        $this->saveAnswerRow($overdue, 1, 'definitely wrong');

        $submitted = app(SubmitOverdueAttempts::class)->execute();

        $this->assertSame(1, $submitted);
        $stored = Attempt::query()->findOrFail($overdue->id);
        $this->assertInstanceOf(Scored::class, $stored->state);
        $this->assertSame(0, $stored->raw_score);
        $this->assertSame(40, $stored->question_count);
        $this->assertEquals(CarbonImmutable::parse('2026-10-22 09:00:00'), $stored->submitted_at);
    }

    public function test_leaves_attempts_within_their_time_or_grace_period(): void
    {
        $running = $this->timedAttempt('2026-10-22 09:30:00');
        $inGrace = $this->timedAttempt(
            CarbonImmutable::parse('2026-10-22 09:00:00')->subSeconds(Attempt::DEADLINE_GRACE_SECONDS)->toDateTimeString(),
        );
        $section = Section::query()->where('exam_version_id', $this->version->id)->firstOrFail();
        $practice = Attempt::factory()->forVersion($this->version)->practice($section->id)->create([
            'started_at' => CarbonImmutable::parse('2026-10-20 09:00:00'),
        ]);
        $alreadyScored = Attempt::factory()->forVersion($this->version)->scored()->create([
            'deadline' => CarbonImmutable::parse('2026-10-22 08:00:00'),
        ]);

        $this->assertSame(0, app(SubmitOverdueAttempts::class)->execute());

        foreach ([$running, $inGrace, $practice] as $attempt) {
            $this->assertInstanceOf(InProgress::class, Attempt::query()->findOrFail($attempt->id)->state);
        }
        $this->assertEquals($alreadyScored->scored_at, Attempt::query()->findOrFail($alreadyScored->id)->scored_at);
    }

    public function test_a_late_answer_submits_the_attempt_and_is_refused(): void
    {
        $attempt = $this->timedAttempt('2026-10-22 08:59:00');

        try {
            app(SaveAnswer::class)->execute(new SaveAnswerData(
                learnerId: $attempt->learner_id,
                attemptId: $attempt->id,
                questionId: $this->question(1)->id,
                answer: 'TRUE',
            ));
            $this->fail('A late answer was saved.');
        } catch (AttemptDeadlinePassed) {
            $this->assertInstanceOf(Scored::class, Attempt::query()->findOrFail($attempt->id)->state);
            $this->assertNull(
                AttemptAnswer::query()->where('attempt_id', $attempt->id)->where('question_id', $this->question(1)->id)->sole()->answer,
            );
        }
    }

    public function test_the_scheduled_command_runs_the_sweep(): void
    {
        $overdue = $this->timedAttempt('2026-10-22 08:30:00');

        $command = $this->artisan('practice:submit-overdue');
        $this->assertInstanceOf(PendingCommand::class, $command);
        // Held in a variable, the command would only run when it goes out of scope.
        $command
            ->expectsOutput('Submitted 1 overdue attempt(s).')
            ->assertSuccessful()
            ->run();

        $this->assertInstanceOf(Scored::class, Attempt::query()->findOrFail($overdue->id)->state);
    }

    private function timedAttempt(string $deadline): Attempt
    {
        $deadline = CarbonImmutable::parse($deadline);

        return Attempt::factory()->forVersion($this->version)->create([
            'started_at' => $deadline->subHour(),
            'deadline' => $deadline,
        ]);
    }

    private function saveAnswerRow(Attempt $attempt, int $number, string $answer): void
    {
        AttemptAnswer::factory()->for($attempt)->create([
            'learner_id' => $attempt->learner_id,
            'question_id' => $this->question($number)->id,
            'answer' => $answer,
        ]);
    }

    private function question(int $number): Question
    {
        return Question::query()->inVersion($this->version->id)->where('number', $number)->firstOrFail();
    }
}
