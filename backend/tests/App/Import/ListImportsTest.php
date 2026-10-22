<?php

declare(strict_types=1);

namespace Tests\App\Import;

use App\Models\User;
use Domain\Import\Models\ImportJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-11 AC1.
final class ListImportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/imports')->assertUnauthorized();
    }

    public function test_lists_only_the_learners_imports_newest_first(): void
    {
        $learner = User::factory()->create();
        $older = ImportJob::factory()->withSourceDocument()->succeeded(examVersionId: 7)
            ->create(['learner_id' => $learner->id, 'created_at' => now()->subDay()]);
        $newer = ImportJob::factory()->withSourceDocument()->failed()->create(['learner_id' => $learner->id]);
        ImportJob::factory()->create();

        $this->actingAs($learner, 'sanctum')
            ->getJson('/api/imports')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.status', 'failed')
            ->assertJsonPath('data.0.failureCode', 'invalid_ai_response')
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.1.status', 'succeeded')
            ->assertJsonPath('data.1.examVersionId', 7)
            ->assertJsonPath('data.1.inputTokens', 48_000)
            ->assertJsonPath('data.1.outputTokens', 9_500)
            ->assertJsonPath('data.1.fileName', 'cambridge-ielts-18.pdf');
    }

    public function test_the_failure_reason_is_not_exposed(): void
    {
        $learner = User::factory()->create();
        ImportJob::factory()->failed('Stack trace with internal paths')->create(['learner_id' => $learner->id]);

        $response = $this->actingAs($learner, 'sanctum')->getJson('/api/imports')->assertOk();

        $this->assertStringNotContainsString('Stack trace', $response->getContent() ?: '');
    }

    public function test_no_imports_gives_an_empty_list(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/imports')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }
}
