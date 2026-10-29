<?php

declare(strict_types=1);

namespace Domain\Import\Actions;

use Domain\Exam\Contracts\CreatesExamDraft;
use Domain\Exam\Contracts\Exceptions\InvalidExamDraft;
use Domain\Import\Data\ExtractionInput;
use Domain\Import\Enums\ImportFailure;
use Domain\Import\Events\ExtractionSucceeded;
use Domain\Import\Exceptions\InvalidAiResponse;
use Domain\Import\Exceptions\InvalidImport;
use Domain\Import\Extraction\ExamExtractor;
use Domain\Import\Models\ImportJob;
use Domain\Import\Models\SourceDocument;
use Domain\Import\Pdf\PdfPages;
use Domain\Import\States\Extracting;
use Domain\Import\States\Uploaded;
use Domain\Shared\Exceptions\AiRequestRejected;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Turns an uploaded PDF into an exam draft (ARCHITECTURE §6): cut the selected pages, ask
 * the extractor, create the draft in Exam. Bad output fails the import for the learner to
 * retry; anything else (network, timeouts) is thrown so the queue retries.
 */
final readonly class RunExtraction
{
    public function __construct(
        private PdfPages $pdfPages,
        private ExamExtractor $extractor,
        private CreatesExamDraft $createsExamDraft,
        private RecordExtractionFailure $recordFailure,
        private Filesystems $filesystems,
    ) {}

    public function execute(int $importJobId): void
    {
        $importJob = $this->claim($importJobId);
        if ($importJob === null) {
            return;
        }

        $selectedPdf = $this->temporaryPdfPath();

        try {
            $this->extractInto($importJob, $selectedPdf);
        } catch (InvalidImport $exception) {
            $this->recordFailure->execute($importJob->id, ImportFailure::UnreadablePdf, $exception->getMessage());
        } catch (InvalidAiResponse $exception) {
            $this->recordFailure->execute($importJob->id, ImportFailure::InvalidAiResponse, $exception->getMessage());
        } catch (InvalidExamDraft $exception) {
            $this->recordFailure->execute($importJob->id, ImportFailure::InvalidDraft, $exception->getMessage());
        } catch (AiRequestRejected $exception) {
            $this->recordFailure->execute($importJob->id, ImportFailure::ExtractionError, $exception->getMessage());
        } finally {
            if (is_file($selectedPdf)) {
                unlink($selectedPdf);
            }
        }
    }

    /**
     * Moves a new import to Extracting. Returns null when there is nothing to do: the import
     * already ended, or it failed and waits for the learner to retry.
     */
    private function claim(int $importJobId): ?ImportJob
    {
        return DB::transaction(function () use ($importJobId): ?ImportJob {
            $importJob = ImportJob::query()->with('sourceDocument')->lockForUpdate()->findOrFail($importJobId);

            if ($importJob->state instanceof Uploaded) {
                $importJob->startExtraction();
            }

            // Extracting: first run, a retry started by RetryImport, or the queue retrying this job.
            return $importJob->state instanceof Extracting ? $importJob : null;
        });
    }

    /**
     * @throws InvalidImport|InvalidAiResponse|InvalidExamDraft|AiRequestRejected
     */
    private function extractInto(ImportJob $importJob, string $selectedPdf): void
    {
        $document = $importJob->sourceDocument
            ?? throw new RuntimeException("Import [{$importJob->id}] has no source document.");

        $ranges = array_filter([$importJob->question_pages, $importJob->answer_pages]);
        $this->pdfPages->extract($this->localPathOf($document), $ranges, $selectedPdf);

        $result = $this->extractor->extract(new ExtractionInput(
            pdfPath: $selectedPdf,
            module: $importJob->module,
            questionPageCount: $importJob->question_pages->pageCount(),
            answerPageCount: $importJob->answer_pages?->pageCount() ?? 0,
        ));

        $examVersionId = $this->createsExamDraft->execute(
            $result->exam->toDraft($importJob->learner_id, $importJob->title, $importJob->module),
        );

        DB::transaction(function () use ($importJob, $examVersionId, $result): void {
            $importJob->markAsSucceeded($examVersionId, $result->usage);

            event(new ExtractionSucceeded(
                learnerId: $importJob->learner_id,
                importJobId: $importJob->id,
                examVersionId: $examVersionId,
            ));
        });
    }

    private function localPathOf(SourceDocument $document): string
    {
        return $this->filesystems->disk($document->disk)->path($document->path);
    }

    private function temporaryPdfPath(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'import-');
        if ($path === false) {
            throw new RuntimeException('Could not create a temporary file for the selected pages.');
        }
        unlink($path);

        return $path.'.pdf';
    }
}
