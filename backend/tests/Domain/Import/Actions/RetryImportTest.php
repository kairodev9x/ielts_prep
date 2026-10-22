<?php

declare(strict_types=1);

namespace Tests\Domain\Import\Actions;

use Domain\Import\Actions\RetryImport;
use Domain\Import\Data\RetryImportData;
use Domain\Import\Exceptions\ImportNotRetryable;
use Domain\Import\Jobs\ExtractExamJob;
use Domain\Import\Models\ImportJob;
use Domain\Import\States\Extracting;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// SPEC US-11 AC3: retry without uploading again.
final class RetryImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_extracts_a_failed_import_again(): void
    {
        $importJob = ImportJob::factory()->withSourceDocument()->failed()->create();

        $this->retry($importJob->learner_id, $importJob->id);

        $stored = ImportJob::query()->findOrFail($importJob->id);
        $this->assertInstanceOf(Extracting::class, $stored->state);
        $this->assertNull($stored->failure_code);
        $this->assertNull($stored->failure_reason);
        Queue::assertPushedOn('ai', ExtractExamJob::class, fn (ExtractExamJob $job): bool => $job->importJobId === $importJob->id);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notFailed(): iterable
    {
        yield 'uploaded' => ['uploaded'];
        yield 'extracting' => ['extracting'];
        yield 'succeeded' => ['succeeded'];
    }

    #[DataProvider('notFailed')]
    public function test_only_a_failed_import_can_be_retried(string $state): void
    {
        $factory = ImportJob::factory();
        $importJob = match ($state) {
            'extracting' => $factory->extracting()->create(),
            'succeeded' => $factory->succeeded(examVersionId: 1)->create(),
            default => $factory->create(),
        };

        try {
            $this->retry($importJob->learner_id, $importJob->id);
            $this->fail('The retry should have been refused.');
        } catch (ImportNotRetryable $exception) {
            $this->assertSame("Import [{$importJob->id}] has not failed, so it cannot be retried.", $exception->getMessage());
        }

        Queue::assertNothingPushed();
    }

    public function test_cannot_retry_another_learners_import(): void
    {
        $importJob = ImportJob::factory()->failed()->create();
        $other = ImportJob::factory()->create();

        $this->expectException(ModelNotFoundException::class);

        $this->retry($other->learner_id, $importJob->id);
    }

    private function retry(int $learnerId, int $importJobId): ImportJob
    {
        return $this->app->make(RetryImport::class)->execute(new RetryImportData($learnerId, $importJobId));
    }
}
