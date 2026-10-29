<?php

declare(strict_types=1);

namespace Domain\Exam\Data;

use Domain\Shared\Enums\Module;
use Spatie\LaravelData\Data;

final class StartBlankExamDraftData extends Data
{
    public function __construct(
        public readonly int $learnerId,
        public readonly string $title,
        public readonly Module $module,
    ) {}
}
