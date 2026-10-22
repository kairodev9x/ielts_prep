<?php

declare(strict_types=1);

namespace Tests\Domain\LearnerProfile\Mastery;

use Domain\LearnerProfile\Mastery\RecentAccuracyCalculator;
use Domain\LearnerProfile\ValueObjects\Mastery;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

// ADR-0011: share right among the 20 latest; weak with ≥ 8 answers below 60 %.
final class RecentAccuracyCalculatorTest extends TestCase
{
    public function test_is_the_share_right_among_the_answers(): void
    {
        $mastery = (new RecentAccuracyCalculator)->calculate([true, false, true, true]);

        $this->assertSame(0.75, $mastery->value);
        $this->assertSame(4, $mastery->sampleSize);
    }

    public function test_only_the_20_latest_count(): void
    {
        // 20 latest all wrong, older ones all right.
        $outcomes = [...array_fill(0, 20, false), ...array_fill(0, 30, true)];

        $mastery = (new RecentAccuracyCalculator)->calculate($outcomes);

        $this->assertSame(0.0, $mastery->value);
        $this->assertSame(20, $mastery->sampleSize);
        $this->assertSame(20, (new RecentAccuracyCalculator)->window());
    }

    public function test_no_answers_is_no_mastery_and_no_sample(): void
    {
        $mastery = (new RecentAccuracyCalculator)->calculate([]);

        $this->assertSame(0.0, $mastery->value);
        $this->assertSame(0, $mastery->sampleSize);
        $this->assertFalse($mastery->isWeakness());
    }

    public function test_a_weakness_needs_8_answers_and_under_60_percent(): void
    {
        $this->assertTrue((new Mastery(0.5, 8))->isWeakness());
        $this->assertFalse((new Mastery(0.5, 7))->isWeakness(), 'too few answers');
        $this->assertFalse((new Mastery(0.6, 20))->isWeakness(), '60 % is not below 60 %');
        $this->assertTrue((new Mastery(0.55, 20))->isWeakness());
        $this->assertFalse((new Mastery(0.0, 7))->hasEnoughSamples());
    }

    public function test_refuses_impossible_values(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Mastery(1.2, 5);
    }
}
