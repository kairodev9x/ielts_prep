<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Data;

use Carbon\CarbonImmutable;
use Domain\Practice\Events\Data\QuestionResult;

final readonly class RecordAttemptOutcomesData
{
    /**
     * @param  int  $attemptId  Practice domain id
     * @param  list<QuestionResult>  $results  every question of the attempt
     * @param  CarbonImmutable  $occurredAt  when the attempt was scored
     */
    public function __construct(
        public int $learnerId,
        public int $attemptId,
        public array $results,
        public CarbonImmutable $occurredAt,
    ) {}
}
