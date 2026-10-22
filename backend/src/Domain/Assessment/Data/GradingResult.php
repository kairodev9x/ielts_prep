<?php

declare(strict_types=1);

namespace Domain\Assessment\Data;

use Domain\Assessment\ValueObjects\CriterionScores;
use Domain\Shared\Data\AiUsage;

final readonly class GradingResult
{
    public function __construct(
        public CriterionScores $scores,
        public AiUsage $usage,
    ) {}
}
