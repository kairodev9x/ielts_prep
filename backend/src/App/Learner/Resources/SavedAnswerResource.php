<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\Practice\Models\AttemptAnswer;
use LogicException;

final class SavedAnswerResource extends ApiResource
{
    public function __construct(
        public readonly int $questionId,
        public readonly ?string $answer,
        public readonly CarbonImmutable $savedAt,
    ) {}

    public static function fromModel(AttemptAnswer $answer): self
    {
        return new self(
            questionId: $answer->question_id,
            answer: $answer->answer,
            savedAt: $answer->updated_at ?? throw new LogicException('An answer is only shown once it is saved.'),
        );
    }
}
