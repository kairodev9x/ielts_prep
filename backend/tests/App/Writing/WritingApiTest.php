<?php

declare(strict_types=1);

namespace Tests\App\Writing;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\Assessment\Jobs\GradeEssayJob;
use Domain\Assessment\Models\WritingSubmission;
use Domain\LearnerProfile\Models\CriterionMastery;
use Domain\Shared\Enums\WritingCriterion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

// SPEC US-40–US-42, US-50 AC4–AC5.
final class WritingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $this->postJson('/api/writing-submissions', ['prompt' => 'Q', 'essay' => 'E'])->assertUnauthorized();
        $this->getJson('/api/writing-submissions')->assertUnauthorized();
        $this->getJson('/api/stats/writing-criteria')->assertUnauthorized();
    }

    public function test_submits_an_essay_for_grading(): void
    {
        Queue::fake();
        $learner = User::factory()->create();

        $this->actingAs($learner, 'sanctum')
            ->postJson('/api/writing-submissions', ['prompt' => 'Discuss both views.', 'essay' => 'One two three four five.'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.wordCount', 5)
            ->assertJsonPath('data.criteria', null)
            ->assertJsonPath('data.overallBand', null);

        Queue::assertPushed(GradeEssayJob::class);
    }

    public function test_submitting_validates_the_input(): void
    {
        $learner = User::factory()->create();

        $this->actingAs($learner, 'sanctum')
            ->postJson('/api/writing-submissions', ['prompt' => '', 'essay' => str_repeat('a', 20_001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['prompt', 'essay']);

        $this->actingAs($learner, 'sanctum')
            ->postJson('/api/writing-submissions', ['prompt' => 'Question', 'essay' => '   '])
            ->assertUnprocessable();
    }

    public function test_shows_a_graded_essay_with_every_criterion(): void
    {
        $submission = WritingSubmission::factory()->graded(['grammatical_range' => 5.5])->create();

        $this->actingAs($this->ownerOf($submission), 'sanctum')
            ->getJson("/api/writing-submissions/{$submission->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'graded')
            ->assertJsonPath('data.overallBand', 6.5)
            ->assertJsonCount(4, 'data.criteria')
            ->assertJsonPath('data.criteria.0.criterion', 'task_response')
            ->assertJsonPath('data.criteria.3.band', 5.5)
            ->assertJsonPath('data.criteria.0.issues.0', [
                'excerpt' => 'cities should invest',
                'suggestion' => 'cities ought to invest',
                'explanation' => 'A more formal modal verb.',
            ])
            ->assertJsonMissingPath('data.failureReason');
    }

    public function test_lists_the_learners_essays_newest_first(): void
    {
        $learner = User::factory()->create();
        $older = WritingSubmission::factory()->graded()->create(['learner_id' => $learner->id, 'submitted_at' => CarbonImmutable::parse('2026-10-20')]);
        $newer = WritingSubmission::factory()->failed()->create(['learner_id' => $learner->id, 'submitted_at' => CarbonImmutable::parse('2026-10-25')]);
        WritingSubmission::factory()->create();

        $this->actingAs($learner, 'sanctum')
            ->getJson('/api/writing-submissions')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.status', 'failed')
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.1.overallBand', 6.5);
    }

    public function test_retries_a_failed_grading_and_refuses_otherwise(): void
    {
        Queue::fake();
        $failed = WritingSubmission::factory()->failed()->create();
        $graded = WritingSubmission::factory()->graded()->create(['learner_id' => $failed->learner_id]);
        $learner = $this->ownerOf($failed);

        $this->actingAs($learner, 'sanctum')
            ->postJson("/api/writing-submissions/{$failed->id}/retry")
            ->assertOk()
            ->assertJsonPath('data.status', 'grading')
            ->assertJsonPath('data.failureCode', null);

        $this->actingAs($learner, 'sanctum')
            ->postJson("/api/writing-submissions/{$graded->id}/retry")
            ->assertConflict()
            ->assertJsonPath('error.code', 'grading_not_retryable');
    }

    public function test_another_learner_gets_403(): void
    {
        $submission = WritingSubmission::factory()->failed()->create();
        $stranger = User::factory()->create();

        $this->actingAs($stranger, 'sanctum')->getJson("/api/writing-submissions/{$submission->id}")->assertForbidden();
        $this->actingAs($stranger, 'sanctum')->postJson("/api/writing-submissions/{$submission->id}/retry")->assertForbidden();
    }

    public function test_writing_statistics(): void
    {
        $learner = User::factory()->create();
        foreach (['task_response' => 7.0, 'coherence_cohesion' => 7.0, 'lexical_resource' => 7.0, 'grammatical_range' => 6.0] as $criterion => $band) {
            CriterionMastery::factory()->create([
                'learner_id' => $learner->id,
                'criterion' => WritingCriterion::from($criterion),
                'average_band' => $band,
                'sample_size' => 4,
            ]);
        }
        $graded = WritingSubmission::factory()->graded()->create(['learner_id' => $learner->id, 'graded_at' => CarbonImmutable::parse('2026-10-25 10:00:00')]);
        WritingSubmission::factory()->failed()->create(['learner_id' => $learner->id]);

        $this->actingAs($learner, 'sanctum')
            ->getJson('/api/stats/writing-criteria')
            ->assertOk()
            ->assertJsonPath('data.window', 5)
            ->assertJsonPath('data.minEssays', 3)
            ->assertJsonPath('data.gap', 0.5)
            ->assertJsonPath('data.criteria.3', ['criterion' => 'grammatical_range', 'averageBand' => 6, 'sampleSize' => 4, 'isWeakness' => true])
            ->assertJsonPath('data.criteria.0.isWeakness', false);

        $this->actingAs($learner, 'sanctum')
            ->getJson('/api/stats/writing-bands')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0', ['submissionId' => $graded->id, 'band' => 6.5, 'gradedAt' => '2026-10-25T10:00:00+00:00']);
    }

    public function test_criteria_without_essays_have_no_average(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/stats/writing-criteria')
            ->assertOk()
            ->assertJsonPath('data.criteria.0', ['criterion' => 'task_response', 'averageBand' => null, 'sampleSize' => 0, 'isWeakness' => false]);
    }

    private function ownerOf(WritingSubmission $submission): User
    {
        return User::query()->findOrFail($submission->learner_id);
    }
}
