<?php

declare(strict_types=1);

namespace Domain\Shared\Data;

use Spatie\LaravelData\Data;

/**
 * Cost and provenance of one AI call (ADR-0008, ADR-0012).
 */
final class AiUsage extends Data
{
    /**
     * @param  string  $promptVersion  e.g. "import/extract-reading.v1"
     */
    public function __construct(
        public readonly string $model,
        public readonly string $promptVersion,
        public readonly int $inputTokens,
        public readonly int $outputTokens,
        public readonly int $durationMs,
    ) {}
}
