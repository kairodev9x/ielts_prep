<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\Practice\Models\Attempt;
use LogicException;

/**
 * One scored Test attempt on the Reading band chart (SPEC US-50 AC4).
 */
final class BandPointResource extends ApiResource
{
    public function __construct(
        public readonly int $attemptId,
        public readonly int $examVersionId,
        public readonly float $band,
        public readonly int $rawScore,
        public readonly CarbonImmutable $scoredAt,
    ) {}

    public static function fromModel(Attempt $attempt): self
    {
        return new self(
            attemptId: $attempt->id,
            examVersionId: $attempt->exam_version_id,
            band: $attempt->band->value ?? throw new LogicException('A scored test has a band.'),
            rawScore: $attempt->raw_score ?? throw new LogicException('A scored test has a raw score.'),
            scoredAt: $attempt->scored_at ?? throw new LogicException('A scored test has a scoring time.'),
        );
    }
}
