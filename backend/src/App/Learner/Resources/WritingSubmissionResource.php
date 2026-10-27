<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\Assessment\Enums\GradingFailure;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Assessment\ValueObjects\CriterionScore;

/**
 * S-41: an essay and, once graded, its bands and feedback per criterion. The technical
 * failure reason stays on the server; the SPA explains `failureCode`.
 */
final class WritingSubmissionResource extends ApiResource
{
    /**
     * @param  list<CriterionScoreResource>|null  $criteria  in WritingCriterion order, once graded
     */
    public function __construct(
        public readonly int $id,
        public readonly string $prompt,
        public readonly string $essay,
        public readonly int $wordCount,
        public readonly WritingStatus $status,
        public readonly ?float $overallBand,
        public readonly ?array $criteria,
        public readonly ?GradingFailure $failureCode,
        public readonly CarbonImmutable $submittedAt,
        public readonly ?CarbonImmutable $gradedAt,
    ) {}

    public static function fromModel(WritingSubmission $submission): self
    {
        return new self(
            id: $submission->id,
            prompt: $submission->prompt,
            essay: $submission->essay,
            wordCount: $submission->word_count,
            status: WritingStatus::of($submission),
            overallBand: $submission->overall_band?->value,
            criteria: $submission->criterion_scores === null
                ? null
                : array_map(fn (CriterionScore $score): CriterionScoreResource => CriterionScoreResource::fromValueObject($score), $submission->criterion_scores->scores),
            failureCode: $submission->failure_code,
            submittedAt: $submission->submitted_at,
            gradedAt: $submission->graded_at,
        );
    }
}
