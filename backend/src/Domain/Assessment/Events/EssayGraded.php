<?php

declare(strict_types=1);

namespace Domain\Assessment\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * An essay has its bands: what LearnerProfile measures criterion mastery from (ADR-0011).
 */
final readonly class EssayGraded implements ShouldDispatchAfterCommit
{
    /**
     * @param  array<string, float>  $criterionBands  band by WritingCriterion value
     */
    public function __construct(
        public int $learnerId,
        public int $submissionId,
        public float $overallBand,
        public array $criterionBands,
        public CarbonImmutable $gradedAt,
    ) {}
}
