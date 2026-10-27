<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Mastery;

use Domain\LearnerProfile\ValueObjects\CriterionAverage;

/**
 * ADR-0011 MVP: the mean band of the criterion over the 5 latest essays.
 */
final class RecentAverageCalculator implements CriterionMasteryCalculator
{
    public const int WINDOW = 5;

    public function window(): int
    {
        return self::WINDOW;
    }

    public function calculate(array $bands): CriterionAverage
    {
        $recent = array_slice($bands, 0, self::WINDOW);
        if ($recent === []) {
            return new CriterionAverage(0.0, 0);
        }

        return new CriterionAverage(round(array_sum($recent) / count($recent), 2), count($recent));
    }
}
