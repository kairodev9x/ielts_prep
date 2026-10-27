<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Shared\Enums\WritingCriterion;

final class CriterionMasteryResource extends ApiResource
{
    /**
     * @param  float|null  $averageBand  mean band over the latest essays; null before the first
     */
    public function __construct(
        public readonly WritingCriterion $criterion,
        public readonly ?float $averageBand,
        public readonly int $sampleSize,
        public readonly bool $isWeakness,
    ) {}
}
