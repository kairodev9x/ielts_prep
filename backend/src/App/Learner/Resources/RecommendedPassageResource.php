<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\LearnerProfile\Data\RecommendedPassage;

final class RecommendedPassageResource extends ApiResource
{
    /**
     * @param  int  $questionCount  questions of the weak type in this passage
     * @param  CarbonImmutable|null  $lastPractisedAt  null when never practised
     */
    public function __construct(
        public readonly int $examId,
        public readonly string $examTitle,
        public readonly int $examVersionId,
        public readonly int $sectionId,
        public readonly int $position,
        public readonly ?string $title,
        public readonly int $questionCount,
        public readonly ?CarbonImmutable $lastPractisedAt,
    ) {}

    public static function fromPassage(RecommendedPassage $passage): self
    {
        return new self(
            examId: $passage->examId,
            examTitle: $passage->examTitle,
            examVersionId: $passage->examVersionId,
            sectionId: $passage->sectionId,
            position: $passage->position,
            title: $passage->title,
            questionCount: $passage->questionCount,
            lastPractisedAt: $passage->lastPractisedAt,
        );
    }
}
