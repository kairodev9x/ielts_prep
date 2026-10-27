<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\Assessment\Models\WritingSubmission;

/**
 * One essay in the Writing history (S-42): date, question, overall band.
 */
final class WritingSubmissionSummaryResource extends ApiResource
{
    public function __construct(
        public readonly int $id,
        public readonly string $prompt,
        public readonly int $wordCount,
        public readonly WritingStatus $status,
        public readonly ?float $overallBand,
        public readonly CarbonImmutable $submittedAt,
    ) {}

    public static function fromModel(WritingSubmission $submission): self
    {
        return new self(
            id: $submission->id,
            prompt: $submission->prompt,
            wordCount: $submission->word_count,
            status: WritingStatus::of($submission),
            overallBand: $submission->overall_band?->value,
            submittedAt: $submission->submitted_at,
        );
    }
}
