<?php

declare(strict_types=1);

namespace Domain\Import\Data;

use Domain\Shared\Enums\Module;
use Spatie\LaravelData\Data;

/**
 * What an extractor reads: a PDF holding only the pages the learner selected, question
 * pages first, then answer pages (ADR-0012).
 */
final class ExtractionInput extends Data
{
    public function __construct(
        public readonly string $pdfPath,
        public readonly Module $module,
        public readonly int $questionPageCount,
        public readonly int $answerPageCount,
    ) {}
}
