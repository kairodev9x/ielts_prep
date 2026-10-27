<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Readers;

use Domain\LearnerProfile\Data\CriterionOverview;
use Domain\LearnerProfile\Mastery\CriterionWeaknesses;
use Domain\LearnerProfile\Models\CriterionMastery;

/**
 * SPEC US-50 AC5: the learner's mean band per Writing criterion and the weak ones.
 */
final class CriterionOverviewReader
{
    public function read(int $learnerId): CriterionOverview
    {
        $averages = [];
        foreach (CriterionMastery::query()->ownedBy($learnerId)->get() as $mastery) {
            $averages[$mastery->criterion->value] = $mastery->toAverage();
        }

        return new CriterionOverview($averages, CriterionWeaknesses::among($averages));
    }
}
