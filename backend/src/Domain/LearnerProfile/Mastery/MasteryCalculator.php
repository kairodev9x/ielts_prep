<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Mastery;

use Domain\LearnerProfile\ValueObjects\Mastery;

/**
 * How mastery of a question type is worked out from the learner's answers (ADR-0011).
 * Behind an interface so a richer model can replace the MVP one.
 */
interface MasteryCalculator
{
    /**
     * How many of the latest outcomes the calculation looks at.
     */
    public function window(): int;

    /**
     * @param  list<bool>  $outcomes  whether each answer was right, newest first, at most window() of them
     */
    public function calculate(array $outcomes): Mastery;
}
