<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Data;

use Carbon\CarbonImmutable;

final readonly class RecordEssayOutcomeData
{
    /**
     * @param  int  $submissionId  Assessment domain id
     * @param  array<string, float>  $criterionBands  band by WritingCriterion value
     */
    public function __construct(
        public int $learnerId,
        public int $submissionId,
        public array $criterionBands,
        public CarbonImmutable $occurredAt,
    ) {}
}
