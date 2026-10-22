<?php

declare(strict_types=1);

namespace Domain\Assessment\Data;

use Spatie\LaravelData\Data;

final class SubmitEssayData extends Data
{
    /**
     * @param  string  $prompt  the Task 2 question (MVP: typed in by the learner)
     */
    public function __construct(
        public readonly int $learnerId,
        public readonly string $prompt,
        public readonly string $essay,
    ) {}
}
