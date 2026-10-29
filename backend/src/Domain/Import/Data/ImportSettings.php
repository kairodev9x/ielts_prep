<?php

declare(strict_types=1);

namespace Domain\Import\Data;

/**
 * Where uploaded PDFs are kept and the limits they must meet (ADR-0012). Built from
 * config/import.php by App, so the domain never reads config keys.
 */
final readonly class ImportSettings
{
    /**
     * @param  string  $disk  private filesystem disk for the PDFs
     * @param  string  $directory  folder on that disk; each learner gets a subfolder
     * @param  int  $maxPages  question and answer pages together
     */
    public function __construct(
        public string $disk,
        public string $directory,
        public int $maxFileBytes,
        public int $maxPages,
    ) {}
}
