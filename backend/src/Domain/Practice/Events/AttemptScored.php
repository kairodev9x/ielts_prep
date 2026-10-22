<?php

declare(strict_types=1);

namespace Domain\Practice\Events;

use Carbon\CarbonImmutable;
use Domain\Practice\Events\Data\QuestionResult;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class AttemptScored implements ShouldDispatchAfterCommit
{
    /**
     * @param  string  $mode  AttemptMode value: "practice" or "test"
     * @param  string|null  $band  e.g. "6.5"; Test mode only
     * @param  list<QuestionResult>  $results  every question of the attempt, answered or not
     */
    public function __construct(
        public int $learnerId,
        public int $attemptId,
        public int $examVersionId,
        public string $mode,
        public int $rawScore,
        public int $questionCount,
        public ?string $band,
        public array $results,
        public CarbonImmutable $scoredAt,
    ) {}
}
