<?php

declare(strict_types=1);

namespace Tests\App\Import;

use App\Models\User;
use Domain\Import\Models\ImportJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// SPEC US-11 AC5.
final class DeleteImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_guest_gets_401(): void
    {
        $importJob = ImportJob::factory()->failed()->create();

        $this->deleteJson("/api/imports/{$importJob->id}")->assertUnauthorized();
    }

    public function test_deletes_a_failed_import(): void
    {
        $importJob = ImportJob::factory()->withSourceDocument()->failed()->create();

        $this->actingAs($this->ownerOf($importJob), 'sanctum')
            ->deleteJson("/api/imports/{$importJob->id}")
            ->assertNoContent();

        $this->getJson('/api/imports')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_an_import_that_has_not_failed_gets_409(): void
    {
        $importJob = ImportJob::factory()->extracting()->create();

        $this->actingAs($this->ownerOf($importJob), 'sanctum')
            ->deleteJson("/api/imports/{$importJob->id}")
            ->assertConflict()
            ->assertJsonPath('error.code', 'import_not_deletable');
    }

    public function test_another_learners_import_answers_404(): void
    {
        $importJob = ImportJob::factory()->failed()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->deleteJson("/api/imports/{$importJob->id}")
            ->assertNotFound();

        $this->assertTrue(ImportJob::query()->whereKey($importJob->id)->exists());
    }

    private function ownerOf(ImportJob $importJob): User
    {
        return User::query()->findOrFail($importJob->learner_id);
    }
}
