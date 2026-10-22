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

    /**
     * The shape stored in the `options` JSON columns.
     *
     * @param  list<self>|null  $options
     * @return list<array{label: string, text: string}>|null
     */
    public static function listToArray(?array $options): ?array
    {
        return $options === null
            ? null
            : array_map(fn (self $option): array => ['label' => $option->label, 'text' => $option->text], $options);
    }
}
