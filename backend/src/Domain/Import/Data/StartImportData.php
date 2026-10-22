<?php

declare(strict_types=1);

namespace Domain\Import\Data;

use Domain\Import\ValueObjects\PageRange;
use Domain\Shared\Enums\Module;
use Spatie\LaravelData\Data;

final class StartImportData extends Data
{
    /**
     * @param  string  $filePath  local path of the uploaded file (e.g. the request's temp file)
     * @param  string  $originalName  file name as the learner uploaded it
     * @param  PageRange|null  $answerPages  without them, answers are filled in during review (ADR-0012)
     */
    public function __construct(
        public readonly int $learnerId,
        public readonly string $title,
        public readonly Module $module,
        public readonly string $filePath,
        public readonly string $originalName,
        public readonly PageRange $questionPages,
        public readonly ?PageRange $answerPages,
    ) {}
}
