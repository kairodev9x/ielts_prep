<?php

declare(strict_types=1);

namespace Tests\App\Security;

use App\Models\User;
use Domain\Assessment\Models\WritingSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

// SPEC §8: endpoints that call the AI are limited per learner and day.
final class AiRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Config::set('ai.rate_limits.gradings_per_day', 2);
    }

    public function test_grading_stops_at_the_daily_limit_retries_included(): void
    {
        $learner = User::factory()->create();
        $failed = WritingSubmission::factory()->failed()->create(['learner_id' => $learner->id]);

        $this->submitEssay($learner)->assertCreated();
        $this->actingAs($learner, 'sanctum')->postJson("/api/writing-submissions/{$failed->id}/retry")->assertOk();

        $this->submitEssay($learner)
            ->assertTooManyRequests()
            ->assertJsonPath('error.code', 'ai_rate_limited')
            ->assertJsonPath('error.details.limit', 2)
            ->assertHeader('Retry-After');
        $this->assertSame(2, WritingSubmission::query()->ownedBy($learner->id)->count());
    }

    public function test_the_limit_is_per_learner_and_resets_the_next_day(): void
    {
        $learner = User::factory()->create();
        $this->submitEssay($learner)->assertCreated();
        $this->submitEssay($learner)->assertCreated();
        $this->submitEssay($learner)->assertTooManyRequests();

        $this->submitEssay(User::factory()->create())->assertCreated();

        $this->travel(1)->days();
        $this->submitEssay($learner)->assertCreated();
    }

    public function test_imports_have_their_own_limit(): void
    {
        Config::set('ai.rate_limits.imports_per_day', 1);
        $learner = User::factory()->create();

        // The form is invalid, but the request still counts: the limit guards the endpoint.
        $this->actingAs($learner, 'sanctum')->postJson('/api/imports', [])->assertUnprocessable();
        $this->actingAs($learner, 'sanctum')
            ->postJson('/api/imports', [])
            ->assertTooManyRequests()
            ->assertJsonPath('error.details.kind', 'ai-import');

        $this->submitEssay($learner)->assertCreated();
    }

    /**
     * @return TestResponse<JsonResponse>
     */
    private function submitEssay(User $learner): TestResponse
    {
        return $this->actingAs($learner, 'sanctum')
            ->postJson('/api/writing-submissions', ['prompt' => 'Discuss both views.', 'essay' => 'Public transport matters.']);
    }
}
