<?php

declare(strict_types=1);

namespace Tests\Domain\Assessment\Actions;

use App\Models\User;
use Domain\Assessment\Actions\GradeEssay;
use Domain\Assessment\Actions\RetryGrading;
use Domain\Assessment\Actions\SubmitEssay;
use Domain\Assessment\Data\EssayToGrade;
use Domain\Assessment\Data\GradingResult;
use Domain\Assessment\Data\RetryGradingData;
use Domain\Assessment\Data\SubmitEssayData;
use Domain\Assessment\Enums\GradingFailure;
use Domain\Assessment\Events\EssayGraded;
use Domain\Assessment\Events\EssaySubmitted;
use Domain\Assessment\Events\GradingFailed;
use Domain\Assessment\Exceptions\GradingNotRetryable;
use Domain\Assessment\Exceptions\InvalidEssay;
use Domain\Assessment\Exceptions\InvalidGradingResponse;
use Domain\Assessment\Grading\EssayGrader;
use Domain\Assessment\Jobs\GradeEssayJob;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Assessment\States\Failed;
use Domain\Assessment\States\Graded;
use Domain\Assessment\States\Grading;
use Domain\Assessment\States\Submitted;
use Domain\Shared\Exceptions\AiRequestRejected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

// SPEC US-40, ARCHITECTURE: Writing flow.
final class SubmitAndGradeEssayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([EssaySubmitted::class, EssayGraded::class, GradingFailed::class]);
    }

    public function test_submitting_stores_the_essay_and_queues_its_grading(): void
    {
        Queue::fake();
        $learner = User::factory()->create();

        $submission = app(SubmitEssay::class)->execute(new SubmitEssayData($learner->id, '  Discuss both views. ', "  One two\nthree   four.  "));

        $stored = WritingSubmission::query()->findOrFail($submission->id);
        $this->assertInstanceOf(Submitted::class, $stored->state);
        $this->assertSame('Discuss both views.', $stored->prompt);
        $this->assertSame("One two\nthree   four.", $stored->essay);
        $this->assertSame(4, $stored->word_count);
        Event::assertDispatched(EssaySubmitted::class);
        Queue::assertPushedOn('ai', GradeEssayJob::class, fn (GradeEssayJob $job): bool => $job->submissionId === $submission->id);
    }

    public function test_refuses_a_blank_prompt_or_essay(): void
    {
        Queue::fake();
        $learner = User::factory()->create();

        foreach ([['', 'An essay.'], ['A prompt.', "  \n "]] as [$prompt, $essay]) {
            try {
                app(SubmitEssay::class)->execute(new SubmitEssayData($learner->id, $prompt, $essay));
                $this->fail('A blank submission was accepted.');
            } catch (InvalidEssay) {
                // expected
            }
        }

        $this->assertSame(0, WritingSubmission::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_grading_stores_the_bands_and_reports_them(): void
    {
        $submission = WritingSubmission::factory()->create();

        app(GradeEssay::class)->execute($submission->id);

        $stored = WritingSubmission::query()->findOrFail($submission->id);
        $this->assertInstanceOf(Graded::class, $stored->state);
        $this->assertSame('6.5', (string) $stored->overall_band);
        $this->assertSame('mock', $stored->ai_model);
        Event::assertDispatched(
            EssayGraded::class,
            fn (EssayGraded $event): bool => $event->submissionId === $submission->id
                && $event->overallBand === 6.5
                && $event->criterionBands === ['task_response' => 6.5, 'coherence_cohesion' => 6.0, 'lexical_resource' => 6.5, 'grammatical_range' => 6.0],
        );
    }

    public function test_an_invalid_ai_answer_fails_the_grading_for_the_learner(): void
    {
        $this->graderThrows(InvalidGradingResponse::because(['criteria: missing']));
        $submission = WritingSubmission::factory()->create();

        app(GradeEssay::class)->execute($submission->id);

        $stored = WritingSubmission::query()->findOrFail($submission->id);
        $this->assertInstanceOf(Failed::class, $stored->state);
        $this->assertSame(GradingFailure::InvalidAiResponse, $stored->failure_code);
        Event::assertDispatched(GradingFailed::class, fn (GradingFailed $event): bool => $event->failureCode === 'invalid_ai_response');
    }

    public function test_a_request_the_ai_service_rejects_fails_the_grading(): void
    {
        $this->graderThrows(AiRequestRejected::because('HTTP 400 prompt is too long'));
        $submission = WritingSubmission::factory()->create();

        app(GradeEssay::class)->execute($submission->id);

        $stored = WritingSubmission::query()->findOrFail($submission->id);
        $this->assertInstanceOf(Failed::class, $stored->state);
        $this->assertSame(GradingFailure::GradingError, $stored->failure_code);
    }

    public function test_a_temporary_error_is_left_to_the_queue_and_its_last_failure_is_recorded(): void
    {
        $this->graderThrows(new RuntimeException('Connection reset'));
        $submission = WritingSubmission::factory()->create();

        try {
            app(GradeEssay::class)->execute($submission->id);
            $this->fail('A temporary error was swallowed.');
        } catch (RuntimeException) {
            $this->assertInstanceOf(Grading::class, WritingSubmission::query()->findOrFail($submission->id)->state);
        }

        (new GradeEssayJob($submission->id))->failed(new RuntimeException('Connection reset'));

        $stored = WritingSubmission::query()->findOrFail($submission->id);
        $this->assertInstanceOf(Failed::class, $stored->state);
        $this->assertSame(GradingFailure::GradingError, $stored->failure_code);
    }

    public function test_grading_a_graded_essay_again_does_nothing(): void
    {
        $submission = WritingSubmission::factory()->graded()->create();
        $this->graderThrows(new RuntimeException('The grader must not be called.'));

        app(GradeEssay::class)->execute($submission->id);

        Event::assertNotDispatched(EssayGraded::class);
    }

    public function test_a_failed_grading_can_be_retried_without_writing_again(): void
    {
        Queue::fake();
        $submission = WritingSubmission::factory()->failed()->create();

        app(RetryGrading::class)->execute(new RetryGradingData($submission->learner_id, $submission->id));

        $stored = WritingSubmission::query()->findOrFail($submission->id);
        $this->assertInstanceOf(Grading::class, $stored->state);
        $this->assertNull($stored->failure_code);
        Queue::assertPushed(GradeEssayJob::class);
    }

    public function test_only_a_failed_grading_can_be_retried(): void
    {
        $submission = WritingSubmission::factory()->graded()->create();

        $this->expectException(GradingNotRetryable::class);

        app(RetryGrading::class)->execute(new RetryGradingData($submission->learner_id, $submission->id));
    }

    public function test_end_to_end_on_the_sync_queue(): void
    {
        $learner = User::factory()->create();

        $submission = app(SubmitEssay::class)->execute(new SubmitEssayData($learner->id, 'Discuss both views.', 'Public transport matters more than new roads in big cities.'));

        $this->assertInstanceOf(Graded::class, WritingSubmission::query()->findOrFail($submission->id)->state);
    }

    private function graderThrows(\Throwable $exception): void
    {
        $this->app->instance(EssayGrader::class, new readonly class($exception) implements EssayGrader
        {
            public function __construct(private \Throwable $exception) {}

            public function grade(EssayToGrade $essay): GradingResult
            {
                throw $this->exception;
            }
        });
    }
}
