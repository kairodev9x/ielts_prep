<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Spatie\LaravelData\Data;

/**
 * "NO MORE THAN TWO WORDS AND/OR A NUMBER" => maxWords 2, allowsNumber true.
 */
final class WordLimitSnapshot extends Data
{
    public function __construct(
        public readonly int $maxWords,
        public readonly bool $allowsNumber,
    ) {}
}
