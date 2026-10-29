<?php

declare(strict_types=1);

namespace Tests\Domain\Import\Actions;

use Closure;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\States\Draft;
use Domain\Import\Actions\RunExtraction;
use Domain\Import\Data\ExtractionInput;
use Domain\Import\Data\ExtractionResult;
use Domain\Import\Enums\ImportFailure;
use Domain\Import\Events\ExtractionFailed;
use Domain\Import\Events\ExtractionSucceeded;
use Domain\Import\Exceptions\InvalidAiResponse;
use Domain\Import\Extraction\ExamExtractor;
use Domain\Import\Models\ImportJob;
use Domain\Import\Pdf\PdfPages;
use Domain\Import\States\Extracting;
use Domain\Import\States\Failed;
use Domain\Import\States\Succeeded;
use Domain\Shared\Enums\Module;
use Domain\Shared\Exceptions\AiRequestRejected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Support\Ai\MockExamExtractor;
use Tests\Domain\Import\Concerns\CreatesUploadedImports;
use Tests\TestCase;

// ARCHITECTURE §6 steps 2–3, ADR-0008.
final class RunExtractionTest extends TestCase
{
    use CreatesUploadedImports;
    use RefreshDatabase;

    /** @var list<array{input: ExtractionInput, pages: int}> */
    private array $calls = [];

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([ExtractionSucceeded::class, ExtractionFailed::class]);
    }

    public function test_creates_the_exam_draft_and_records_the_outcome(): void
    {
        $importJob = $this->uploadedImport(['title' => 'Cambridge 18 – Test 1 – Reading', 'module' => Module::GeneralTraining]);

        $this->runExtraction($importJob);

        $stored = ImportJob::query()->findOrFail($importJob->id);
        $this->assertInstanceOf(Succeeded::class, $stored->state);
        $this->assertSame(MockExamExtractor::MODEL, $stored->ai_model);
        $this->assertSame(0, $stored->input_tokens);

        $this->assertNotNull($stored->exam_version_id);
        $version = ExamVersion::query()->ownedBy($importJob->learner_id)->with('exam')->findOrFail($stored->exam_version_id);
        $this->assertInstanceOf(Draft::class, $version->state);
        $this->assertSame('Cambridge 18 – Test 1 – Reading', $version->exam->title);
        $this->assertSame(Module::GeneralTraining, $version->exam->module);
        $this->assertSame(3, $version->sections()->count());

        Event::assertDispatched(
            ExtractionSucceeded::class,
            fn (ExtractionSucceeded $event): bool => $event->importJobId === $importJob->id && $event->examVersionId === $version->id,
        );
    }

    public function test_sends_only_the_selected_pages_to_the_extractor(): void
    {
        $importJob = $this->uploadedImport();
        $this->useExtractor(fn (ExtractionInput $input): ExtractionResult => $this->mockResult($input));

        $this->runExtraction($importJob);

        $this->assertCount(1, $this->calls);
        $this->assertSame(4, $this->calls[0]['pages']);
        $this->assertSame(3, $this->calls[0]['input']->questionPageCount);
        $this->assertSame(1, $this->calls[0]['input']->answerPageCount);
        $this->assertFileDoesNotExist($this->calls[0]['input']->pdfPath);
    }

    public function test_without_answer_pages_only_the_question_pages_are_sent(): void
    {
        $importJob = $this->uploadedImport(['answer_pages' => null]);
        $this->useExtractor(fn (ExtractionInput $input): ExtractionResult => $this->mockResult($input));

        $this->runExtraction($importJob);

        $this->assertSame(3, $this->calls[0]['pages']);
        $this->assertSame(0, $this->calls[0]['input']->answerPageCount);
    }

    public function test_an_invalid_ai_response_fails_the_import(): void
    {
        $importJob = $this->uploadedImport();
        $this->useExtractor(fn (): never => throw InvalidAiResponse::because(['sections.0.groups is required.']));

        $this->runExtraction($importJob);

        $this->assertFailedWith($importJob, ImportFailure::InvalidAiResponse, 'sections.0.groups is required.');
    }

    public function test_an_exam_that_cannot_be_a_draft_fails_the_import(): void
    {
        $importJob = $this->uploadedImport();
        // Question 8 allows NO MORE THAN TWO WORDS.
        $this->useExtractor(fn (ExtractionInput $input): ExtractionResult => $this->mockResult($input, function (array $response): array {
            Arr::set($response, 'sections.0.groups.1.questions.0.accepted_answers', ['small glass beads']);

            return $response;
        }));

        $this->runExtraction($importJob);

        $this->assertFailedWith($importJob, ImportFailure::InvalidDraft, 'Question 8 has an invalid answer');
        $this->assertSame(0, Exam::query()->count());
    }

    public function test_an_unreadable_pdf_fails_the_import(): void
    {
        $importJob = $this->uploadedImport();
        Storage::disk('local')->put("imports/{$importJob->learner_id}/fixture.pdf", 'not a pdf');

        $this->runExtraction($importJob);

        $this->assertFailedWith($importJob, ImportFailure::UnreadablePdf, 'not a readable PDF');
    }

    public function test_a_request_the_ai_service_rejects_fails_the_import(): void
    {
        $importJob = $this->uploadedImport();
        $this->useExtractor(fn (): never => throw AiRequestRejected::because('HTTP 413 Request too large.'));

        $this->runExtraction($importJob);

        $this->assertFailedWith($importJob, ImportFailure::ExtractionError, 'HTTP 413 Request too large.');
    }

    public function test_a_temporary_error_is_thrown_for_the_queue_to_retry(): void
    {
        $importJob = $this->uploadedImport();
        $this->useExtractor(function (ExtractionInput $input): never {
            $this->calls[] = ['input' => $input, 'pages' => 0];

            throw new RuntimeException('Connection timed out.');
        });

        try {
            $this->runExtraction($importJob);
            $this->fail('The error should reach the queue.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Connection timed out.', $exception->getMessage());
        }

        $this->assertInstanceOf(Extracting::class, ImportJob::query()->findOrFail($importJob->id)->state);
        $this->assertFileDoesNotExist($this->calls[0]['input']->pdfPath);
        Event::assertNotDispatched(ExtractionFailed::class);
    }

    public function test_the_queue_retrying_an_extraction_finishes_it(): void
    {
        $importJob = $this->uploadedImport();
        $importJob->startExtraction();

        $this->runExtraction($importJob);

        $this->assertInstanceOf(Succeeded::class, ImportJob::query()->findOrFail($importJob->id)->state);
    }

    public function test_an_import_that_already_ended_is_left_alone(): void
    {
        $succeeded = $this->uploadedImport();
        $succeeded->startExtraction();
        $succeeded->markAsSucceeded(42, $this->mockResult(null)->usage);
        $this->useExtractor(fn (): never => throw new RuntimeException('Must not be called.'));

        $this->runExtraction($succeeded);

        $this->assertSame(42, ImportJob::query()->findOrFail($succeeded->id)->exam_version_id);
        $this->assertSame(0, Exam::query()->count());
    }

    public function test_a_failed_import_waits_for_the_learner_to_retry(): void
    {
        $failed = $this->uploadedImport();
        $failed->startExtraction();
        $failed->markAsFailed(ImportFailure::InvalidAiResponse, 'Bad JSON.');

        $this->runExtraction($failed);

        $this->assertInstanceOf(Failed::class, ImportJob::query()->findOrFail($failed->id)->state);
        $this->assertSame(0, Exam::query()->count());
    }

    private function runExtraction(ImportJob $importJob): void
    {
        $this->app->make(RunExtraction::class)->execute($importJob->id);
    }

    /**
     * @param  Closure(ExtractionInput): ExtractionResult  $extract
     */
    private function useExtractor(Closure $extract): void
    {
        $this->app->instance(ExamExtractor::class, new readonly class($extract) implements ExamExtractor
        {
            /**
             * @param  Closure(ExtractionInput): ExtractionResult  $extract
             */
            public function __construct(private Closure $extract) {}

            public function extract(ExtractionInput $input): ExtractionResult
            {
                return ($this->extract)($input);
            }
        });
    }

    /**
     * The mock's answer, optionally changed; records what the extractor received.
     *
     * @param  (Closure(array<mixed>): array<mixed>)|null  $change
     */
    private function mockResult(?ExtractionInput $input, ?Closure $change = null): ExtractionResult
    {
        $fixture = resource_path('fixtures/ai/extract-reading.json');

        if ($input !== null) {
            $this->calls[] = ['input' => $input, 'pages' => $this->app->make(PdfPages::class)->count($input->pdfPath)];
        }

        if ($change !== null) {
            $response = json_decode((string) file_get_contents($fixture), true);
            $this->assertIsArray($response);
            $fixture = tempnam(sys_get_temp_dir(), 'fixture-').'.json';
            file_put_contents($fixture, json_encode($change($response)));
        }

        return (new MockExamExtractor($fixture))->extract(
            $input ?? new ExtractionInput('/dev/null', Module::Academic, 1, 0),
        );
    }

    private function assertFailedWith(ImportJob $importJob, ImportFailure $failure, string $reason): void
    {
        $stored = ImportJob::query()->findOrFail($importJob->id);
        $this->assertInstanceOf(Failed::class, $stored->state);
        $this->assertSame($failure, $stored->failure_code);
        $this->assertStringContainsString($reason, (string) $stored->failure_reason);
        $this->assertNull($stored->exam_version_id);

        Event::assertDispatched(
            ExtractionFailed::class,
            fn (ExtractionFailed $event): bool => $event->importJobId === $importJob->id && $event->failureCode === $failure->value,
        );
        Event::assertNotDispatched(ExtractionSucceeded::class);
    }
}
