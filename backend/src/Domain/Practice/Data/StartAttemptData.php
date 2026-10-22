<?php

declare(strict_types=1);

namespace Domain\Practice\Data;

use Domain\Practice\Enums\AttemptMode;
use Spatie\LaravelData\Data;

final class StartAttemptData extends Data
{
    /**
     * @param  int|null  $sectionId  the section to practise; required in Practice mode, absent in Test mode
     */
    public function __construct(
        public readonly int $learnerId,
        public readonly int $examVersionId,
        public readonly AttemptMode $mode,
        public readonly ?int $sectionId,
    ) {}
}
