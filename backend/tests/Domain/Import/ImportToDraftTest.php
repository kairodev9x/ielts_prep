<?php

declare(strict_types=1);

namespace Tests\Domain\Import;

use App\Models\User;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\States\Draft;
use Domain\Import\Actions\StartImport;
use Domain\Import\Data\StartImportData;
use Domain\Import\Models\ImportJob;
use Domain\Import\States\Succeeded;
use Domain\Import\ValueObjects\PageRange;
use Domain\Shared\Enums\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// PLAN M2-04 done-when: upload → job → a Draft exam version (mock extractor, real qpdf, sync queue).
final class ImportToDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_uploaded_pdf_becomes_an_exam_draft(): void
    {
        Storage::fake('local');
        $learner = User::factory()->create();

        $importJob = $this->app->make(StartImport::class)->execute(new StartImportData(
            learnerId: $learner->id,
            title: 'Cambridge 18 – Test 1 – Reading',
            module: Module::Academic,
            filePath: __DIR__.'/../../Fixtures/public/five-pages.pdf',
            originalName: 'cambridge-18.pdf',
            questionPages: new PageRange(1, 4),
            answerPages: new PageRange(5, 5),
        ));

        $stored = ImportJob::query()->findOrFail($importJob->id);
        $this->assertInstanceOf(Succeeded::class, $stored->state);
        $this->assertNotNull($stored->exam_version_id);

        $version = ExamVersion::query()->ownedBy($learner->id)->findOrFail($stored->exam_version_id);
        $this->assertInstanceOf(Draft::class, $version->state);
        $this->assertSame(40, Question::query()->ownedBy($learner->id)->inVersion($version->id)->count());
    }
}
