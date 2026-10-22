<?php

declare(strict_types=1);

namespace Tests\App\Import;

use App\Models\User;
use Domain\Import\Jobs\ExtractExamJob;
use Domain\Import\Models\ImportJob;
use Domain\Import\States\Extracting;
use Domain\Import\States\Failed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

// SPEC US-11 AC3.
final class RetryImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_guest_gets_401(): void
    {
        $importJob = ImportJob::factory()->failed()->create();

        $this->postJson("/api/imports/{$importJob->id}/retry")->assertUnauthorized();
    }

    public function test_retries_a_failed_import(): void
    {
        $importJob = ImportJob::factory()->withSourceDocument()->failed()->create();

        $this->actingAs($this->ownerOf($importJob), 'sanctum')
            ->postJson("/api/imports/{$importJob->id}/retry")
            ->assertOk()
            ->assertJsonPath('data.id', $importJob->id)
            ->assertJsonPath('data.status', 'extracting')
            ->assertJsonPath('data.failureCode', null);

        $this->assertInstanceOf(Extracting::class, ImportJob::query()->findOrFail($importJob->id)->state);
        Queue::assertPushed(ExtractExamJob::class);
    }

    public function test_an_import_that_has_not_failed_gets_409(): void
    {
        $importJob = ImportJob::factory()->extracting()->create();

        $this->actingAs($this->ownerOf($importJob), 'sanctum')
            ->postJson("/api/imports/{$importJob->id}/retry")
            ->assertConflict()
            ->assertJsonPath('error.code', 'import_not_retryable');

        Queue::assertNothingPushed();
    }

    public function test_another_learner_gets_403(): void
    {
        $importJob = ImportJob::factory()->failed()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson("/api/imports/{$importJob->id}/retry")
            ->assertForbidden();

        $this->assertInstanceOf(Failed::class, ImportJob::query()->findOrFail($importJob->id)->state);
        Queue::assertNothingPushed();
    }

    private function ownerOf(ImportJob $importJob): User
    {
        return User::query()->findOrFail($importJob->learner_id);
    }
}
