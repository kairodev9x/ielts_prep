<?php

declare(strict_types=1);

namespace Tests\Domain\Import\Actions;

use App\Models\User;
use Domain\Import\Actions\StartImport;
use Domain\Import\Data\StartImportData;
use Domain\Import\Events\ExamPdfUploaded;
use Domain\Import\Exceptions\InvalidImport;
use Domain\Import\Jobs\ExtractExamJob;
use Domain\Import\Models\ImportJob;
use Domain\Import\Models\SourceDocument;
use Domain\Import\Pdf\PdfPages;
use Domain\Import\States\Uploaded;
use Domain\Import\ValueObjects\PageRange;
use Domain\Shared\Enums\Module;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// SPEC US-10, ADR-0012.
final class StartImportTest extends TestCase
{
    use RefreshDatabase;

    private const string PDF = __DIR__.'/../../../Fixtures/public/five-pages.pdf';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Queue::fake();
        Event::fake([ExamPdfUploaded::class]);
        $this->pdfWithPages(150);
    }

    public function test_stores_the_pdf_privately_and_records_the_import(): void
    {
        $learner = User::factory()->create();

        $importJob = $this->start($this->data($learner->id));

        $stored = ImportJob::query()->with('sourceDocument')->findOrFail($importJob->id);
        $this->assertInstanceOf(Uploaded::class, $stored->state);
        $this->assertSame('Cambridge 18 – Test 1 – Reading', $stored->title);
        $this->assertSame(Module::Academic, $stored->module);
        $this->assertTrue($stored->question_pages->equals(new PageRange(18, 31)));
        $this->assertTrue($stored->answer_pages?->equals(new PageRange(130, 131)));

        $document = $stored->sourceDocument;
        $this->assertNotNull($document);
        $this->assertSame($learner->id, $document->learner_id);
        $this->assertSame('local', $document->disk);
        $this->assertStringStartsWith("imports/{$learner->id}/", $document->path);
        $this->assertStringEndsWith('.pdf', $document->path);
        $this->assertSame('cambridge-18.pdf', $document->original_name);
        $this->assertSame(filesize(self::PDF), $document->size_bytes);
        $this->assertSame(150, $document->page_count);
        $this->assertSame(hash_file('sha256', self::PDF), $document->sha256);
        Storage::disk('local')->assertExists($document->path);
    }

    public function test_queues_the_extraction_and_announces_the_upload(): void
    {
        $learner = User::factory()->create();

        $importJob = $this->start($this->data($learner->id));

        Queue::assertPushedOn('ai', ExtractExamJob::class, fn (ExtractExamJob $job): bool => $job->importJobId === $importJob->id);
        Event::assertDispatched(
            ExamPdfUploaded::class,
            fn (ExamPdfUploaded $event): bool => $event->importJobId === $importJob->id && $event->learnerId === $learner->id,
        );
    }

    public function test_answer_pages_are_optional(): void
    {
        $learner = User::factory()->create();

        $importJob = $this->start($this->data($learner->id, answerPages: null));

        $this->assertNull(ImportJob::query()->findOrFail($importJob->id)->answer_pages);
    }

    public function test_accepts_exactly_the_page_limit(): void
    {
        $learner = User::factory()->create();

        $this->start($this->data($learner->id, questionPages: new PageRange(1, 38), answerPages: new PageRange(149, 150)));

        $this->assertSame(1, ImportJob::query()->count());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function rejectedImports(): iterable
    {
        yield 'blank title' => [['title' => '   '], 'An import needs a title.'];
        yield 'too many pages' => [
            ['questionPages' => new PageRange(1, 39), 'answerPages' => new PageRange(140, 141)],
            '41 pages are selected; at most 40 can be imported at once.',
        ];
        yield 'question pages past the end' => [
            ['questionPages' => new PageRange(140, 151), 'answerPages' => null],
            'Pages 140–151 are outside the document, which has 150 pages.',
        ];
        yield 'answer pages past the end' => [
            ['answerPages' => new PageRange(151, 151)],
            'Pages 151 are outside the document, which has 150 pages.',
        ];
        yield 'overlapping pages' => [
            ['answerPages' => new PageRange(30, 33)],
            'The answer pages overlap the question pages.',
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('rejectedImports')]
    public function test_rejects_an_import_and_keeps_nothing(array $overrides, string $message): void
    {
        $learner = User::factory()->create();

        try {
            $this->start(StartImportData::from([...$this->data($learner->id)->all(), ...$overrides]));
            $this->fail('The import should have been rejected.');
        } catch (InvalidImport $exception) {
            $this->assertSame($message, $exception->getMessage());
        }

        $this->assertNothingKept();
    }

    public function test_rejects_a_file_over_the_size_limit(): void
    {
        Config::set('import.max_file_kilobytes', 1);
        $learner = User::factory()->create();

        try {
            $this->start($this->data($learner->id));
            $this->fail('The import should have been rejected.');
        } catch (InvalidImport $exception) {
            $this->assertSame(['sizeBytes' => filesize(self::PDF), 'maxBytes' => 1024], $exception->details());
        }

        $this->assertNothingKept();
    }

    public function test_rejects_a_file_that_is_not_a_readable_pdf(): void
    {
        $this->app->instance(PdfPages::class, new class implements PdfPages
        {
            public function count(string $path): int
            {
                throw InvalidImport::unreadablePdf('not a PDF.');
            }

            public function extract(string $path, array $ranges, string $targetPath): void {}
        });
        $learner = User::factory()->create();

        $this->expectException(InvalidImport::class);

        try {
            $this->start($this->data($learner->id));
        } finally {
            $this->assertNothingKept();
        }
    }

    public function test_removes_the_stored_file_when_recording_fails(): void
    {
        $this->expectException(QueryException::class);

        try {
            // No such learner: the foreign key fails after the file is stored.
            $this->start($this->data(learnerId: 999_999));
        } finally {
            $this->assertSame([], Storage::disk('local')->allFiles());
            $this->assertSame(0, ImportJob::query()->count());
        }
    }

    private function start(StartImportData $data): ImportJob
    {
        return $this->app->make(StartImport::class)->execute($data);
    }

    private function data(int $learnerId, ?PageRange $questionPages = null, ?PageRange $answerPages = new PageRange(130, 131)): StartImportData
    {
        return new StartImportData(
            learnerId: $learnerId,
            title: 'Cambridge 18 – Test 1 – Reading',
            module: Module::Academic,
            filePath: self::PDF,
            originalName: 'cambridge-18.pdf',
            questionPages: $questionPages ?? new PageRange(18, 31),
            answerPages: $answerPages,
        );
    }

    private function pdfWithPages(int $pageCount): void
    {
        $this->app->instance(PdfPages::class, new readonly class($pageCount) implements PdfPages
        {
            public function __construct(private int $pageCount) {}

            public function count(string $path): int
            {
                return $this->pageCount;
            }

            public function extract(string $path, array $ranges, string $targetPath): void {}
        });
    }

    private function assertNothingKept(): void
    {
        $this->assertSame(0, ImportJob::query()->count());
        $this->assertSame(0, SourceDocument::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        Queue::assertNothingPushed();
        Event::assertNotDispatched(ExamPdfUploaded::class);
    }
}
