<?php

declare(strict_types=1);

namespace Tests\Domain\LearnerProfile\Mastery;

use Domain\LearnerProfile\Mastery\CriterionWeaknesses;
use Domain\LearnerProfile\Mastery\RecentAverageCalculator;
use Domain\LearnerProfile\ValueObjects\CriterionAverage;
use Domain\Shared\Enums\WritingCriterion;
use PHPUnit\Framework\TestCase;

// ADR-0011: mean of the 5 latest essays; weak with ≥ 3 essays and ≥ 0.5 under the others.
final class CriterionMasteryTest extends TestCase
{
    public function test_averages_the_5_latest_essays(): void
    {
        $average = (new RecentAverageCalculator)->calculate([7.0, 6.5, 6.0, 6.0, 6.0, 4.0, 4.0]);

        $this->assertSame(6.3, $average->averageBand);
        $this->assertSame(5, $average->sampleSize);
        $this->assertSame(0, (new RecentAverageCalculator)->calculate([])->sampleSize);
    }

    public function test_a_criterion_half_a_band_under_the_others_is_weak(): void
    {
        $weak = CriterionWeaknesses::among($this->averages(grammar: 6.0, others: 6.5, essays: 3));

        $this->assertSame([WritingCriterion::GrammaticalRange], $weak);
    }

    public function test_less_than_half_a_band_under_is_not_weak(): void
    {
        $this->assertSame([], CriterionWeaknesses::among($this->averages(grammar: 6.1, others: 6.5, essays: 5)));
    }

    public function test_needs_3_essays(): void
    {
        $this->assertSame([], CriterionWeaknesses::among($this->averages(grammar: 4.0, others: 7.0, essays: 2)));
    }

    public function test_lists_the_weakest_first(): void
    {
        $averages = [
            'task_response' => new CriterionAverage(7.5, 4),
            'coherence_cohesion' => new CriterionAverage(7.5, 4),
            'lexical_resource' => new CriterionAverage(6.0, 4),
            'grammatical_range' => new CriterionAverage(5.5, 4),
        ];

        $this->assertSame([WritingCriterion::GrammaticalRange, WritingCriterion::LexicalResource], CriterionWeaknesses::among($averages));
    }

    /**
     * @return array<string, CriterionAverage>
     */
    private function averages(float $grammar, float $others, int $essays): array
    {
        return [
            'task_response' => new CriterionAverage($others, $essays),
            'coherence_cohesion' => new CriterionAverage($others, $essays),
            'lexical_resource' => new CriterionAverage($others, $essays),
            'grammatical_range' => new CriterionAverage($grammar, $essays),
        ];
    }
}
