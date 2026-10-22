<?php

declare(strict_types=1);

namespace Domain\Import\Actions;

use Domain\Import\Data\StartImportData;
use Domain\Import\Events\ExamPdfUploaded;
use Domain\Import\Exceptions\InvalidImport;
use Domain\Import\Jobs\ExtractExamJob;
use Domain\Import\Models\ImportJob;
use Domain\Import\Pdf\PdfPages;
use Domain\Import\States\Uploaded;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Accepts a PDF for extraction (SPEC US-10, ADR-0012): checks the limits, keeps the file
 * on a private disk and queues the extraction.
 */
final class StartImport
{
    public function __construct(private readonly PdfPages $pdfPages) {}

    /**
     * @throws InvalidImport
     */
    public function execute(StartImportData $data): ImportJob
    {
        $pageCount = $this->checkedPageCount($data);

        $disk = Config::string('import.disk');
        $path = Storage::disk($disk)->putFileAs(
            Config::string('import.directory').'/'.$data->learnerId,
            $data->filePath,
            Str::uuid7()->toString().'.pdf',
        );
        if ($path === false) {
            throw new RuntimeException('The uploaded PDF could not be stored.');
        }

        try {
            return DB::transaction(function () use ($data, $disk, $path, $pageCount): ImportJob {
                $importJob = ImportJob::query()->create([
                    'learner_id' => $data->learnerId,
                    'title' => trim($data->title),
                    'module' => $data->module,
                    'state' => new Uploaded,
                    'question_pages' => $data->questionPages,
                    'answer_pages' => $data->answerPages,
                ]);

                $importJob->sourceDocument()->create([
                    'learner_id' => $data->learnerId,
                    'disk' => $disk,
                    'path' => $path,
                    'original_name' => $data->originalName,
                    'size_bytes' => Storage::disk($disk)->size($path),
                    'page_count' => $pageCount,
                    'sha256' => hash_file('sha256', $data->filePath),
                ]);

                event(new ExamPdfUploaded(learnerId: $data->learnerId, importJobId: $importJob->id));
                ExtractExamJob::dispatch($importJob->id);

                return $importJob;
            });
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($path);

            throw $exception;
        }
    }

    /**
     * @throws InvalidImport
     */
    private function checkedPageCount(StartImportData $data): int
    {
        if (trim($data->title) === '') {
            throw InvalidImport::blankTitle();
        }

        $maxBytes = Config::integer('import.max_file_kilobytes') * 1024;
        $sizeBytes = filesize($data->filePath);
        if ($sizeBytes === false) {
            throw InvalidImport::unreadablePdf('the uploaded file is missing.');
        }
        if ($sizeBytes > $maxBytes) {
            throw InvalidImport::fileTooLarge($sizeBytes, $maxBytes);
        }

        $selected = $data->questionPages->pageCount() + ($data->answerPages?->pageCount() ?? 0);
        $maxPages = Config::integer('import.max_pages');
        if ($selected > $maxPages) {
            throw InvalidImport::tooManyPages($selected, $maxPages);
        }

        if ($data->answerPages !== null && $data->answerPages->overlaps($data->questionPages)) {
            throw InvalidImport::overlappingPages();
        }

        $pageCount = $this->pdfPages->count($data->filePath);
        foreach (array_filter([$data->questionPages, $data->answerPages]) as $range) {
            if (! $range->fitsWithin($pageCount)) {
                throw InvalidImport::pagesOutsideDocument($range, $pageCount);
            }
        }

        return $pageCount;
    }
}
