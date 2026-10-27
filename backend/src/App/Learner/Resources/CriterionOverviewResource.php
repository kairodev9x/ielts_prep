<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\LearnerProfile\Data\CriterionOverview;
use Domain\LearnerProfile\Mastery\CriterionWeaknesses;
use Domain\LearnerProfile\Mastery\RecentAverageCalculator;
use Domain\Shared\Enums\WritingCriterion;

/**
 * SPEC US-50 AC5: mean band per Writing criterion, weak ones marked, with the rule's numbers.
 */
final class CriterionOverviewResource extends ApiResource
{
    /**
     * @param  list<CriterionMasteryResource>  $criteria  in WritingCriterion order
     * @param  int  $window  latest essays counted
     * @param  int  $minEssays  essays needed before a criterion can be weak
     * @param  float  $gap  bands under the other criteria that make one weak
     */
    public function __construct(
        public readonly array $criteria,
        public readonly int $window,
        public readonly int $minEssays,
        public readonly float $gap,
    ) {}

    public static function fromOverview(CriterionOverview $overview): self
    {
        return new self(
            criteria: array_map(
                fn (WritingCriterion $criterion): CriterionMasteryResource => new CriterionMasteryResource(
                    criterion: $criterion,
                    averageBand: $overview->averages[$criterion->value]->averageBand ?? null,
                    sampleSize: $overview->averages[$criterion->value]->sampleSize ?? 0,
                    isWeakness: in_array($criterion, $overview->weaknesses, true),
                ),
                WritingCriterion::cases(),
            ),
            window: RecentAverageCalculator::WINDOW,
            minEssays: CriterionWeaknesses::MIN_ESSAYS,
            gap: CriterionWeaknesses::GAP,
        );
    }
}
