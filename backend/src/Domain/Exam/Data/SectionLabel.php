<?php

declare(strict_types=1);

namespace Domain\Exam\Data;

use Spatie\LaravelData\Data;

final class SectionLabel extends Data
{
    public function __construct(
        public readonly int $position,
        public readonly ?string $title,
    ) {}
}
