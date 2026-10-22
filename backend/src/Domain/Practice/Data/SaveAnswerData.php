<?php

declare(strict_types=1);

namespace Domain\Practice\Data;

use Spatie\LaravelData\Data;

final class SaveAnswerData extends Data
{
    /**
     * @param  string|null  $answer  as typed or chosen; null or blank clears it
     */
    public function __construct(
        public readonly int $learnerId,
        public readonly int $attemptId,
        public readonly int $questionId,
        public readonly ?string $answer,
    ) {}
}
