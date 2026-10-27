<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\ValueObjects;

use InvalidArgumentException;

/**
 * A learner's mean band on one Writing criterion and how many essays it rests on
 * (GLOSSARY: CriterionMastery).
 */
final readonly class CriterionAverage
{
    public function __construct(
        public float $averageBand,
        public int $sampleSize,
    ) {
        if ($averageBand < 0.0 || $averageBand > 9.0) {
            throw new InvalidArgumentException("An average band is between 0 and 9, got {$averageBand}.");
        }

        if ($sampleSize < 0) {
            throw new InvalidArgumentException("A sample size cannot be negative, got {$sampleSize}.");
        }
    }
}
