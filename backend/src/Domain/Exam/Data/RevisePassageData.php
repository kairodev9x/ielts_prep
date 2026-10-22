<?php

declare(strict_types=1);

namespace Domain\Exam\Data;

use Spatie\LaravelData\Data;

final class RevisePassageData extends Data
{
    public function __construct(
        public readonly int $learnerId,
        public readonly int $sectionId,
        public readonly ?string $title,
        public readonly ?string $passage,
    ) {}
}
