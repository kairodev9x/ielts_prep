<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Mastery;

use Domain\LearnerProfile\ValueObjects\Mastery;

/**
 * ADR-0011 MVP: the share of right answers among the 20 latest questions of the type.
 * Easy to explain: "9 of your last 20 Matching Headings questions were right".
 */
final class RecentAccuracyCalculator implements MasteryCalculator
{
    public const int WINDOW = 20;

    public function window(): int
    {
        return self::WINDOW;
    }

    public function calculate(array $outcomes): Mastery
    {
        $recent = array_slice($outcomes, 0, self::WINDOW);
        if ($recent === []) {
            return new Mastery(0.0, 0);
        }

        $correct = count(array_filter($recent));

        return new Mastery($correct / count($recent), count($recent));
    }
}
