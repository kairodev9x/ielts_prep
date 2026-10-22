<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\ValueObjects;

use InvalidArgumentException;

/**
 * How well a learner handles one question type: a share 0–1 and how many answers it
 * rests on (GLOSSARY: QuestionTypeMastery).
 */
final readonly class Mastery
{
    /** ADR-0011: fewer answers than this say too little to call a type weak. */
    public const int MIN_SAMPLE_FOR_WEAKNESS = 8;

    /** ADR-0011: below this share a type with enough answers is a weakness. */
    public const float WEAKNESS_BELOW = 0.6;

    public function __construct(
        public float $value,
        public int $sampleSize,
    ) {
        if ($value < 0.0 || $value > 1.0) {
            throw new InvalidArgumentException("Mastery is between 0 and 1, got {$value}.");
        }

        if ($sampleSize < 0) {
            throw new InvalidArgumentException("A sample size cannot be negative, got {$sampleSize}.");
        }
    }

    public function hasEnoughSamples(): bool
    {
        return $this->sampleSize >= self::MIN_SAMPLE_FOR_WEAKNESS;
    }

    public function isWeakness(): bool
    {
        return $this->hasEnoughSamples() && $this->value < self::WEAKNESS_BELOW;
    }
}
