<?php

declare(strict_types=1);

namespace Domain\Import\Pdf;

use Domain\Import\Exceptions\InvalidImport;
use Domain\Import\ValueObjects\PageRange;

/**
 * Reads and cuts PDF files (ADR-0012). Implemented in Support\Pdf.
 */
interface PdfPages
{
    /**
     * @throws InvalidImport when the file is not a readable PDF
     */
    public function count(string $path): int;

    /**
     * Writes the given pages, in order, into a new PDF at $targetPath.
     *
     * @param  non-empty-list<PageRange>  $ranges
     *
     * @throws InvalidImport when the file is not a readable PDF
     */
    public function extract(string $path, array $ranges, string $targetPath): void;
}
