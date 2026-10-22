<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\LearnerProfile\Data\QuestionTypeStanding;
use Domain\Shared\Enums\QuestionType;

final class QuestionTypeMasteryResource extends ApiResource
{
    /**
     * @param  float|null  $mastery  share right among the latest answers, 0–1; null before any answer
     * @param  bool  $hasEnoughData  enough answers to judge (SPEC US-50 AC2)
     */
    public function __construct(
        public readonly QuestionType $questionType,
        public readonly ?float $mastery,
        public readonly int $sampleSize,
        public readonly bool $hasEnoughData,
        public readonly bool $isWeakness,
    ) {}

    public static function fromStanding(QuestionTypeStanding $standing): self
    {
        return new self(
            questionType: $standing->questionType,
            mastery: $standing->mastery?->value,
            sampleSize: $standing->mastery->sampleSize ?? 0,
            hasEnoughData: $standing->mastery?->hasEnoughSamples() ?? false,
            isWeakness: $standing->mastery?->isWeakness() ?? false,
        );
    }
}
