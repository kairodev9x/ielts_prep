<?php

declare(strict_types=1);

namespace Tests\App\Import;

use App\Models\User;
use Domain\Import\Models\ImportJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-11 AC2: the SPA polls one import while it runs.
final class ShowImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $importJob = ImportJob::factory()->create();

        $this->getJson("/api/imports/{$importJob->id}")->assertUnauthorized();
    }

    public function test_shows_the_import(): void
    {
        $importJob = ImportJob::factory()->withSourceDocument()->extracting()->create();

        $this->actingAs($this->ownerOf($importJob), 'sanctum')
            ->getJson("/api/imports/{$importJob->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $importJob->id)
            ->assertJsonPath('data.title', $importJob->title)
            ->assertJsonPath('data.module', 'academic')
            ->assertJsonPath('data.status', 'extracting')
            ->assertJsonPath('data.questionPages', ['from' => 18, 'to' => 31])
            ->assertJsonPath('data.answerPages', ['from' => 130, 'to' => 131])
            ->assertJsonPath('data.createdAt', $importJob->created_at?->toAtomString());
    }

    public function test_another_learner_gets_403(): void
    {
        $importJob = ImportJob::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson("/api/imports/{$importJob->id}")
            ->assertForbidden();
    }

    public function test_an_unknown_import_gets_404(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/imports/999999')
            ->assertNotFound();
    }

    private function ownerOf(ImportJob $importJob): User
    {
        return User::query()->findOrFail($importJob->learner_id);
    }
}
