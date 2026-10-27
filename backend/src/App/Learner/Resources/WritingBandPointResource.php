<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\Assessment\Models\WritingSubmission;
use LogicException;

/**
 * One graded essay on the Writing band chart (SPEC US-50 AC4).
 */
final class WritingBandPointResource extends ApiResource
{
    public function __construct(
        public readonly int $submissionId,
        public readonly float $band,
        public readonly CarbonImmutable $gradedAt,
    ) {}

    public static function fromModel(WritingSubmission $submission): self
    {
        return new self(
            submissionId: $submission->id,
            band: $submission->overall_band->value ?? throw new LogicException('A graded essay has a band.'),
            gradedAt: $submission->graded_at ?? throw new LogicException('A graded essay has a grading time.'),
        );
    }
}
