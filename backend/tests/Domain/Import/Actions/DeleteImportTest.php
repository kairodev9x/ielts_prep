<?php

declare(strict_types=1);

namespace Tests\Domain\Import\Actions;

use App\Models\User;
use Database\Factories\Import\ImportJobFactory;
use Domain\Import\Actions\DeleteImport;
use Domain\Import\Data\DeleteImportData;
use Domain\Import\Exceptions\ImportNotDeletable;
use Domain\Import\Models\ImportJob;
use Domain\Import\Models\SourceDocument;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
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

    public function test_deletes_a_failed_import_with_its_pdf(): void
    {
        [$importJob, $path] = $this->importWithPdf(ImportJob::factory()->failed());

        $this->deleteImport($importJob->learner_id, $importJob->id);

        $this->assertFalse(ImportJob::query()->whereKey($importJob->id)->exists());
        $this->assertFalse(SourceDocument::query()->where('import_job_id', $importJob->id)->exists());
        Storage::disk('local')->assertMissing($path);
    }

    public function test_the_pdf_stays_when_the_deletion_rolls_back(): void
    {
        [$importJob, $path] = $this->importWithPdf(ImportJob::factory()->failed());

        try {
            DB::transaction(function () use ($importJob): void {
                $this->deleteImport($importJob->learner_id, $importJob->id);

                throw new RuntimeException('Rolled back.');
            });
        } catch (RuntimeException) {
        }

        $this->assertTrue(ImportJob::query()->whereKey($importJob->id)->exists());
        Storage::disk('local')->assertExists($path);
    }

    public function test_an_import_that_has_not_failed_is_kept(): void
    {
        foreach ([ImportJob::factory(), ImportJob::factory()->extracting(), ImportJob::factory()->succeeded(1)] as $factory) {
            [$importJob, $path] = $this->importWithPdf($factory);

            try {
                $this->deleteImport($importJob->learner_id, $importJob->id);
                $this->fail("A [{$importJob->state}] import was deleted.");
            } catch (ImportNotDeletable) {
                $this->assertTrue(ImportJob::query()->whereKey($importJob->id)->exists());
                Storage::disk('local')->assertExists($path);
            }
        }
    }

    public function test_another_learners_import_is_not_found(): void
    {
        [$importJob] = $this->importWithPdf(ImportJob::factory()->failed());

        $this->expectException(ModelNotFoundException::class);

        $this->deleteImport(User::factory()->create()->id, $importJob->id);
    }

    private function deleteImport(int $learnerId, int $importJobId): void
    {
        app(DeleteImport::class)->execute(new DeleteImportData($learnerId, $importJobId));
    }

    /**
     * @param  ImportJobFactory  $factory
     * @return array{ImportJob, string}
     */
    private function importWithPdf($factory): array
    {
        $importJob = $factory->withSourceDocument()->createOne();
        $document = SourceDocument::query()->where('import_job_id', $importJob->id)->firstOrFail();
        Storage::disk($document->disk)->put($document->path, '%PDF-1.7');

        return [$importJob, $document->path];
    }
}
