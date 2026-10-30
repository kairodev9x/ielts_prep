<?php

declare(strict_types=1);

namespace Domain\Practice\Data;

use Domain\Practice\Enums\AttemptMode;
use Spatie\LaravelData\Data;

/** What S-32 lists (SPEC US-34 AC3): one learner's scored attempts, maybe narrowed. */
final class AttemptHistoryFilter extends Data
{
    /**
     * @param  list<int>|null  $examVersionIds  the versions of one exam (Exam domain ids); null for every exam
     */
    public function __construct(
        public readonly int $learnerId,
        public readonly ?array $examVersionIds = null,
        public readonly ?AttemptMode $mode = null,
    ) {}
}
