<?php

declare(strict_types=1);

namespace Domain\Import\Extraction;

use Domain\Import\Data\ExtractionInput;
use Domain\Import\Data\ExtractionResult;
use Domain\Import\Exceptions\InvalidAiResponse;

/**
 * Reads an exam out of a PDF (ADR-0008). Adapters live in Support\Ai: Claude, and a Mock
 * used in tests and when no API key is set.
 */
interface ExamExtractor
{
    /**
     * @throws InvalidAiResponse when the output does not describe a valid exam
     */
    public function extract(ExtractionInput $input): ExtractionResult;
}
