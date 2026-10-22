<?php

declare(strict_types=1);

namespace Domain\Exam\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ExamDraftCreated implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $learnerId,
        public int $examId,
        public int $examVersionId,
    ) {}
}
