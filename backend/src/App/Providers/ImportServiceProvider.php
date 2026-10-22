<?php

declare(strict_types=1);

namespace App\Providers;

use Domain\Import\Pdf\PdfPages;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;
use Support\Pdf\QpdfPdfPages;

/**
 * Wires the Import domain's interfaces to their adapters in Support.
 */
final class ImportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PdfPages::class, fn (): QpdfPdfPages => new QpdfPdfPages(Config::string('import.qpdf_binary')));
    }
}
