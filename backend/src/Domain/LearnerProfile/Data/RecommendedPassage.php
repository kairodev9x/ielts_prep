<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Data;

use Carbon\CarbonImmutable;

/**
 * A passage to practise one weak question type on.
 */
final readonly class RecommendedPassage
{
    /**
     * @param  int  $questionCount  questions of the weak type in this passage
     * @param  CarbonImmutable|null  $lastPractisedAt  when an attempt on it was last scored; null when never
     */
    public function __construct(
        public int $examId,
        public string $examTitle,
        public int $examVersionId,
        public int $sectionId,
        public int $position,
        public ?string $title,
        public int $questionCount,
        public ?CarbonImmutable $lastPractisedAt,
    ) {}
}
