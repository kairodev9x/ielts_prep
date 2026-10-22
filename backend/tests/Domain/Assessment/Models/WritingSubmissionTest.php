<?php

declare(strict_types=1);

namespace Tests\Domain\Assessment\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Assessment\WritingSubmissionFactory;
use Domain\Assessment\Enums\GradingFailure;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Assessment\States\Failed;
use Domain\Assessment\States\Graded;
use Domain\Assessment\States\Grading;
use Domain\Shared\Enums\WritingCriterion;
use Domain\Shared\States\InvalidStateTransition;
use Domain\Shared\ValueObjects\Band;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WritingSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_stores_the_grading_with_its_overall_band(): void
    {
        $submission = WritingSubmission::factory()->grading()->create();

        $submission->markAsGraded(
            WritingSubmissionFactory::scores(['task_response' => 7.0, 'coherence_cohesion' => 6.0, 'lexical_resource' => 6.0, 'grammatical_range' => 6.0]),
            'claude-opus-5-5',
            2_000,
            1_500,
            CarbonImmutable::parse('2026-10-22 10:00:00'),
        );

        $stored = WritingSubmission::query()->findOrFail($submission->id);
        $this->assertInstanceOf(Graded::class, $stored->state);
        $this->assertEquals(new Band(6.5), $stored->overall_band);
        $this->assertSame(7.0, $stored->criterion_scores?->for(WritingCriterion::TaskResponse)->band->value);
        $this->assertSame(1_500, $stored->output_tokens);
    }

    public function test_a_failure_keeps_its_code_and_retrying_clears_it(): void
    {
        $submission = WritingSubmission::factory()->grading()->create();
        $submission->markAsFailed(GradingFailure::GradingError, 'HTTP 400');

        $failed = WritingSubmission::query()->findOrFail($submission->id);
        $this->assertInstanceOf(Failed::class, $failed->state);
        $this->assertSame(GradingFailure::GradingError, $failed->failure_code);

        $failed->startGrading();

        $retried = WritingSubmission::query()->findOrFail($submission->id);
        $this->assertInstanceOf(Grading::class, $retried->state);
        $this->assertNull($retried->failure_code);
        $this->assertNull($retried->failure_reason);
    }

    public function test_a_graded_essay_cannot_be_graded_again(): void
    {
        $submission = WritingSubmission::factory()->graded()->create();

        $this->expectException(InvalidStateTransition::class);

        $submission->startGrading();
    }
}
