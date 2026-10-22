<?php

declare(strict_types=1);

namespace Support\Pdf;

use Domain\Import\Exceptions\InvalidImport;
use Domain\Import\Pdf\PdfPages;
use Domain\Import\ValueObjects\PageRange;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * PdfPages backed by the qpdf binary (https://qpdf.readthedocs.io).
 */
final readonly class QpdfPdfPages implements PdfPages
{
    /** qpdf exits with 3 when it succeeded but printed warnings. */
    private const int EXIT_WARNINGS = 3;

    /** The shell could not find the binary. */
    private const int EXIT_COMMAND_NOT_FOUND = 127;

    public function __construct(private string $binary) {}

    public function count(string $path): int
    {
        $result = $this->run([$this->binary, '--show-npages', $path]);
        $count = trim($result->output());

        if (! ctype_digit($count)) {
            throw InvalidImport::unreadablePdf("unexpected page count [{$count}].");
        }

        return (int) $count;
    }

    public function extract(string $path, array $ranges, string $targetPath): void
    {
        $pages = implode(',', array_map(fn (PageRange $range): string => "{$range->from}-{$range->to}", $ranges));

        $this->run([$this->binary, '--empty', '--pages', $path, $pages, '--', $targetPath]);
    }

    /**
     * @param  list<string>  $command
     */
    private function run(array $command): ProcessResult
    {
        $result = Process::run($command);

        // A missing tool is a server problem, not a bad upload.
        if ($result->exitCode() === self::EXIT_COMMAND_NOT_FOUND) {
            throw new RuntimeException("qpdf is not installed or not at [{$this->binary}] (config import.qpdf_binary).");
        }

        if (! in_array($result->exitCode(), [0, self::EXIT_WARNINGS], true)) {
            throw InvalidImport::unreadablePdf(trim($result->errorOutput()) ?: 'qpdf failed.');
        }

        return $result;
    }
}
