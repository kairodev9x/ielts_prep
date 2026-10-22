<?php

declare(strict_types=1);

namespace Domain\Import\Data;

use Domain\Shared\Data\AiUsage;
use Spatie\LaravelData\Data;

final class ExtractionResult extends Data
{
    public function __construct(
        public readonly ExtractedExam $exam,
        public readonly AiUsage $usage,
    ) {}
}
