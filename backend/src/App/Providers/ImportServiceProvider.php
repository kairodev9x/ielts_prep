<?php

declare(strict_types=1);

namespace App\Providers;

use Domain\Import\Extraction\ExamExtractor;
use Domain\Import\Pdf\PdfPages;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;
use Support\Ai\MockExamExtractor;
use Support\Pdf\QpdfPdfPages;

/**
 * Wires the Import domain's interfaces to their adapters in Support.
 */
final class ImportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PdfPages::class, fn (): QpdfPdfPages => new QpdfPdfPages(Config::string('import.qpdf_binary')));

        // The Claude adapter arrives in M2-05; until then every environment uses the mock.
        $this->app->bind(ExamExtractor::class, fn (): MockExamExtractor => new MockExamExtractor(
            resource_path('fixtures/ai/extract-reading.json'),
        ));
    }
}
