<?php

declare(strict_types=1);

namespace Domain\Exam\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class QuestionRevised implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $learnerId,
        public int $examVersionId,
        public int $questionId,
    ) {}
}
