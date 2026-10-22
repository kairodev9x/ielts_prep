<?php

declare(strict_types=1);

namespace Domain\Assessment\Data;

use Spatie\LaravelData\Data;

final class EssayToGrade extends Data
{
    /**
     * @param  string  $prompt  the Task 2 question
     */
    public function __construct(
        public readonly string $prompt,
        public readonly string $essay,
        public readonly int $wordCount,
    ) {}
}
