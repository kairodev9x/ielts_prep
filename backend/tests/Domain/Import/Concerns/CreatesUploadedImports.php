<?php

declare(strict_types=1);

namespace Tests\Domain\Import\Concerns;

use Domain\Import\Models\ImportJob;
use Domain\Import\Models\SourceDocument;
use Domain\Import\ValueObjects\PageRange;
use Illuminate\Support\Facades\Storage;

/**
 * An import whose PDF really is on the (fake) disk: the 5-page fixture, questions on
 * pages 1–3 and answers on page 5.
 */
trait CreatesUploadedImports
{
    private const string FIXTURE_PDF = __DIR__.'/../../../Fixtures/public/five-pages.pdf';

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function uploadedImport(array $attributes = []): ImportJob
    {
        Storage::fake('local');

        $importJob = ImportJob::factory()->create([
            'question_pages' => new PageRange(1, 3),
            'answer_pages' => new PageRange(5, 5),
            ...$attributes,
        ]);

        $path = "imports/{$importJob->learner_id}/fixture.pdf";
        Storage::disk('local')->put($path, (string) file_get_contents(self::FIXTURE_PDF));
        SourceDocument::factory()->for($importJob)->create([
            'learner_id' => $importJob->learner_id,
            'disk' => 'local',
            'path' => $path,
            'page_count' => 5,
        ]);

        return $importJob;
    }
}
