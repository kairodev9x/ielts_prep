<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Mastery;

use Domain\LearnerProfile\ValueObjects\CriterionAverage;
use Domain\Shared\Enums\WritingCriterion;

/**
 * ADR-0011: a criterion is weak when it rests on at least 3 essays and sits at least half
 * a band under the mean of the other three. Relative, so a learner at 7 everywhere but
 * 6 in grammar still learns where to focus.
 */
final class CriterionWeaknesses
{
    public const int MIN_ESSAYS = 3;

    public const float GAP = 0.5;

    /**
     * @param  array<string, CriterionAverage>  $averages  by WritingCriterion value
     * @return list<WritingCriterion> weakest first
     */
    public static function among(array $averages): array
    {
        $weak = [];
        foreach (WritingCriterion::cases() as $criterion) {
            $own = $averages[$criterion->value] ?? null;
            if ($own === null || $own->sampleSize < self::MIN_ESSAYS) {
                continue;
            }

            $others = array_filter(
                $averages,
                fn (CriterionAverage $average, string $key): bool => $key !== $criterion->value && $average->sampleSize > 0,
                ARRAY_FILTER_USE_BOTH,
            );
            if ($others === []) {
                continue;
            }

            $othersMean = array_sum(array_map(fn (CriterionAverage $average): float => $average->averageBand, $others)) / count($others);
            // Compared in hundredths so 6.0 against 6.5 counts as exactly half a band.
            if (round(($othersMean - $own->averageBand) * 100) >= self::GAP * 100) {
                $weak[] = $criterion;
            }
        }

        usort($weak, fn (WritingCriterion $a, WritingCriterion $b): int => $averages[$a->value]->averageBand <=> $averages[$b->value]->averageBand);

        return $weak;
    }
}
