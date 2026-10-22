<?php

declare(strict_types=1);

namespace Tests\Support\Pdf;

use Domain\Import\Exceptions\InvalidImport;
use Domain\Import\Pdf\PdfPages;
use Domain\Import\ValueObjects\PageRange;
use RuntimeException;
use Support\Pdf\QpdfPdfPages;
use Tests\TestCase;

// Runs the real qpdf binary (installed locally and in CI, see backend/CLAUDE.md).
final class QpdfPdfPagesTest extends TestCase
{
    private const string PDF = __DIR__.'/../../Fixtures/public/five-pages.pdf';

    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDir = sys_get_temp_dir().'/qpdf-test-'.bin2hex(random_bytes(4));
        mkdir($this->workDir);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->workDir.'/*') ?: []);
        rmdir($this->workDir);

        parent::tearDown();
    }

    public function test_is_the_bound_implementation(): void
    {
        $this->assertInstanceOf(QpdfPdfPages::class, $this->app->make(PdfPages::class));
    }

    public function test_counts_pages(): void
    {
        $this->assertSame(5, $this->pdfPages()->count(self::PDF));
    }

    public function test_extracts_the_selected_pages_in_order(): void
    {
        $target = $this->workDir.'/selected.pdf';

        $this->pdfPages()->extract(self::PDF, [new PageRange(2, 3), new PageRange(5, 5)], $target);

        $this->assertSame(3, $this->pdfPages()->count($target));
    }

    public function test_a_file_that_is_not_a_pdf_is_unreadable(): void
    {
        $notPdf = $this->workDir.'/notes.pdf';
        file_put_contents($notPdf, 'Just some text.');

        $this->expectException(InvalidImport::class);
        $this->expectExceptionMessage('The file is not a readable PDF');

        $this->pdfPages()->count($notPdf);
    }

    public function test_pages_beyond_the_end_cannot_be_extracted(): void
    {
        $this->expectException(InvalidImport::class);

        $this->pdfPages()->extract(self::PDF, [new PageRange(4, 6)], $this->workDir.'/out.pdf');
    }

    public function test_a_missing_binary_is_a_server_error_not_a_bad_file(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('qpdf is not installed');

        (new QpdfPdfPages('/nonexistent/qpdf'))->count(self::PDF);
    }

    private function pdfPages(): PdfPages
    {
        return $this->app->make(PdfPages::class);
    }
}
