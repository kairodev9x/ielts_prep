<?php

declare(strict_types=1);

namespace Domain\Assessment\Grading;

use Domain\Assessment\Data\EssayToGrade;
use Domain\Assessment\Data\GradingResult;
use Domain\Assessment\Exceptions\InvalidGradingResponse;

/**
 * Grades a Writing Task 2 essay on the four criteria (ADR-0008). Adapters live in
 * Support\Ai: Claude, and a Mock used in tests and when no API key is set.
 */
interface EssayGrader
{
    /**
     * @throws InvalidGradingResponse when the output is not a valid grading
     */
    public function grade(EssayToGrade $essay): GradingResult;
}
