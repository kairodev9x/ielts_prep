<?php

declare(strict_types=1);

namespace Domain\Assessment\ValueObjects;

use Domain\Shared\Enums\WritingCriterion;
use Domain\Shared\ValueObjects\Band;
use InvalidArgumentException;

/**
 * The four criterion scores of a graded essay: exactly one per criterion.
 */
final readonly class CriterionScores
{
    /** @var list<CriterionScore> in WritingCriterion order */
    public array $scores;

    /**
     * @param  list<CriterionScore>  $scores
     */
    public function __construct(array $scores)
    {
        $byCriterion = [];
        foreach ($scores as $score) {
            if (isset($byCriterion[$score->criterion->value])) {
                throw new InvalidArgumentException("Criterion [{$score->criterion->value}] is scored twice.");
            }
            $byCriterion[$score->criterion->value] = $score;
        }

        $ordered = [];
        foreach (WritingCriterion::cases() as $criterion) {
            $ordered[] = $byCriterion[$criterion->value]
                ?? throw new InvalidArgumentException("Criterion [{$criterion->value}] has no score.");
        }
        $this->scores = $ordered;
    }

    /**
     * The task band: the mean of the four criteria to the nearest half band, a quarter
     * rounding up (6.25 → 6.5, 6.75 → 7.0), as IELTS rounds an average.
     */
    public function overallBand(): Band
    {
        $sum = array_sum(array_map(fn (CriterionScore $score): float => $score->band->value, $this->scores));

        return new Band(floor(($sum / count($this->scores)) * 2 + 0.5) / 2);
    }

    public function for(WritingCriterion $criterion): CriterionScore
    {
        foreach ($this->scores as $score) {
            if ($score->criterion === $criterion) {
                return $score;
            }
        }

        throw new InvalidArgumentException("Criterion [{$criterion->value}] has no score.");
    }

    /**
     * @param  array<mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $scores = [];
        foreach ($data as $item) {
            if (! is_array($item)) {
                throw new InvalidArgumentException('Stored criterion scores must be a list of objects.');
            }
            $scores[] = CriterionScore::fromArray($item);
        }

        return new self($scores);
    }

    /**
     * @return list<array{criterion: string, band: float, feedback: string, issues: list<array{excerpt: string, suggestion: string, explanation: string}>}>
     */
    public function toArray(): array
    {
        return array_map(fn (CriterionScore $score): array => $score->toArray(), $this->scores);
    }
}
