<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\LearnerProfile\Data\MasteryOverview;
use Domain\LearnerProfile\Data\QuestionTypeStanding;
use Domain\LearnerProfile\Mastery\RecentAccuracyCalculator;
use Domain\LearnerProfile\ValueObjects\Mastery;

/**
 * S-50: mastery per question type and the weaknesses, with the rule's numbers so the
 * screen can explain them (ADR-0011).
 */
final class MasteryOverviewResource extends ApiResource
{
    /**
     * @param  list<QuestionTypeMasteryResource>  $questionTypes
     * @param  list<QuestionTypeMasteryResource>  $weaknesses  weakest first
     * @param  int  $window  latest answers counted per type
     * @param  int  $minSampleSize  answers needed before a type can be weak
     * @param  float  $weaknessBelow  mastery under which a type is weak
     */
    public function __construct(
        public readonly array $questionTypes,
        public readonly array $weaknesses,
        public readonly int $window,
        public readonly int $minSampleSize,
        public readonly float $weaknessBelow,
    ) {}

    public static function fromOverview(MasteryOverview $overview): self
    {
        $map = fn (QuestionTypeStanding $standing): QuestionTypeMasteryResource => QuestionTypeMasteryResource::fromStanding($standing);

        return new self(
            questionTypes: array_map($map, $overview->standings),
            weaknesses: array_map($map, $overview->weaknesses),
            window: RecentAccuracyCalculator::WINDOW,
            minSampleSize: Mastery::MIN_SAMPLE_FOR_WEAKNESS,
            weaknessBelow: Mastery::WEAKNESS_BELOW,
        );
    }
}
