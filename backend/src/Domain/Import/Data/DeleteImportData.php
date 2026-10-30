<?php

declare(strict_types=1);

namespace Domain\Import\Data;

use Spatie\LaravelData\Data;

final class DeleteImportData extends Data
{
    public function __construct(
        public readonly int $learnerId,
        public readonly int $importJobId,
    ) {}
}
