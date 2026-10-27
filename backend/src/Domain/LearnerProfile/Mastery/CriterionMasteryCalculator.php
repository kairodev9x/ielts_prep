<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Mastery;

use Domain\LearnerProfile\ValueObjects\CriterionAverage;

/**
 * How mastery of a Writing criterion is worked out from graded essays (ADR-0011).
 * Behind an interface so a richer model can replace the MVP one.
 */
interface CriterionMasteryCalculator
{
    /**
     * How many of the latest essays the calculation looks at.
     */
    public function window(): int;

    /**
     * @param  list<float>  $bands  the criterion's band in each essay, newest first, at most window() of them
     */
    public function calculate(array $bands): CriterionAverage;
}
