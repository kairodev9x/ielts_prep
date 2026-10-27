<?php

declare(strict_types=1);

namespace Domain\Practice\Data;

use Domain\Shared\ValueObjects\Band;

/**
 * What the library shows about the learner's attempts at one exam, across all of its
 * versions (SPEC US-20 AC1, AC3).
 */
final readonly class ExamAttemptSummary
{
    /**
     * @param  int  $finishedCount  scored attempts, Practice and Test
     * @param  Band|null  $lastBand  of the latest scored Test
     * @param  int|null  $inProgressAttemptId  the latest attempt that can still be continued
     */
    public function __construct(
        public int $finishedCount,
        public ?Band $lastBand,
        public ?int $inProgressAttemptId,
    ) {}
}
