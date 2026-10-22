<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Practice\Models\Attempt;

/**
 * The answer to "Nộp bài": where the attempt stands; the result screen loads the details.
 */
final class SubmittedAttemptResource extends ApiResource
{
    public function __construct(
        public readonly int $id,
        public readonly AttemptStatus $status,
        public readonly ?int $rawScore,
        public readonly ?int $questionCount,
        public readonly ?float $band,
    ) {}

    public static function fromModel(Attempt $attempt): self
    {
        return new self(
            id: $attempt->id,
            status: AttemptStatus::of($attempt),
            rawScore: $attempt->raw_score,
            questionCount: $attempt->question_count,
            band: $attempt->band?->value,
        );
    }
}
