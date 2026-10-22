<?php

declare(strict_types=1);

namespace Domain\Assessment\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class EssaySubmitted implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $learnerId,
        public int $submissionId,
    ) {}
}
