<?php

declare(strict_types=1);

namespace Domain\Shared\ValueObjects;

use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * IELTS band score: 0 to 9 in steps of 0.5.
 */
final readonly class Band implements JsonSerializable, Stringable
{
    public const float MIN = 0.0;

    public const float MAX = 9.0;

    public float $value;

    public function __construct(float $value)
    {
        if ($value < self::MIN || $value > self::MAX || fmod($value * 2, 1.0) !== 0.0) {
            throw new InvalidArgumentException("A band must be between 0 and 9 in steps of 0.5, got {$value}.");
        }

        // Normalise -0.0 so it compares and prints as 0.
        $this->value = $value + 0.0;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return number_format($this->value, 1, '.', '');
    }

    public function jsonSerialize(): float
    {
        return $this->value;
    }
}
