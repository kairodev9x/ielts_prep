<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Spatie\LaravelData\Data;

/**
 * One labelled choice: "A" / "The author's childhood", "iv" / "A new approach to farming".
 */
final class OptionData extends Data
{
    public function __construct(
        public readonly string $label,
        public readonly string $text,
    ) {}
}
