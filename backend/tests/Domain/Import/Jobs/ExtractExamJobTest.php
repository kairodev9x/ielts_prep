<?php

declare(strict_types=1);

namespace Tests\Domain\Import\Jobs;

use Domain\Import\Enums\ImportFailure;
use Domain\Import\Events\ExtractionFailed;
use Domain\Import\Jobs\ExtractExamJob;
use Domain\Import\Models\ImportJob;
use Domain\Import\States\Failed;
use Domain\Import\States\Succeeded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

final class ExtractExamJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_runs_on_the_ai_queue_with_retries(): void
    {
        $job = new ExtractExamJob(importJobId: 7);

        $this->assertSame('ai', $job->queue);
        $this->assertSame(3, $job->tries);
        $this->assertSame([60, 300], $job->backoff());
        $this->assertSame(600, $job->timeout);
        $this->assertLessThan(config('queue.connections.database.retry_after'), $job->timeout);
    }

    public function test_giving_up_fails_the_import_so_the_learner_can_retry(): void
    {
        Event::fake([ExtractionFailed::class]);
        $importJob = ImportJob::factory()->extracting()->create();

        (new ExtractExamJob($importJob->id))->failed(new RuntimeException('Connection timed out.'));

        $stored = ImportJob::query()->findOrFail($importJob->id);
        $this->assertInstanceOf(Failed::class, $stored->state);
        $this->assertSame(ImportFailure::ExtractionError, $stored->failure_code);
        $this->assertSame('The extraction could not be completed: Connection timed out.', $stored->failure_reason);
        Event::assertDispatched(ExtractionFailed::class);
    }

    public function test_giving_up_late_does_not_undo_a_finished_import(): void
    {
        Event::fake([ExtractionFailed::class]);
        $importJob = ImportJob::factory()->succeeded(examVersionId: 5)->create();

        (new ExtractExamJob($importJob->id))->failed(new RuntimeException('Late.'));

        $this->assertInstanceOf(Succeeded::class, ImportJob::query()->findOrFail($importJob->id)->state);
        Event::assertNotDispatched(ExtractionFailed::class);
    }
}
