<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Data;

use Domain\LearnerProfile\ValueObjects\CriterionAverage;
use Domain\Shared\Enums\WritingCriterion;

final readonly class CriterionOverview
{
    /**
     * @param  array<string, CriterionAverage>  $averages  by WritingCriterion value; absent before the first essay
     * @param  list<WritingCriterion>  $weaknesses  weakest first
     */
    public function __construct(
        public array $averages,
        public array $weaknesses,
    ) {}
}
