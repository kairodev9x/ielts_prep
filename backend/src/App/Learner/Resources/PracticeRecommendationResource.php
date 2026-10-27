<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\LearnerProfile\Data\PracticeRecommendation;
use Domain\Shared\Enums\QuestionType;

/**
 * SPEC US-51: a weak question type and the passages to practise it on, best first.
 */
final class PracticeRecommendationResource extends ApiResource
{
    /**
     * @param  float  $mastery  share right among the latest answers, 0–1
     * @param  list<RecommendedPassageResource>  $passages  empty when no exam has this type (AC4)
     */
    public function __construct(
        public readonly QuestionType $questionType,
        public readonly float $mastery,
        public readonly int $sampleSize,
        public readonly array $passages,
    ) {}

    public static function fromRecommendation(PracticeRecommendation $recommendation): self
    {
        return new self(
            questionType: $recommendation->questionType,
            mastery: $recommendation->mastery->value,
            sampleSize: $recommendation->mastery->sampleSize,
            passages: array_map(RecommendedPassageResource::fromPassage(...), $recommendation->passages),
        );
    }
}
