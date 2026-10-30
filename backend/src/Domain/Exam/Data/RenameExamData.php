<?php

declare(strict_types=1);

namespace Domain\Exam\Data;

use Spatie\LaravelData\Data;

final class RenameExamData extends Data
{
    public function __construct(
        public readonly int $learnerId,
        public readonly int $examId,
        public readonly string $title,
    ) {}
}
