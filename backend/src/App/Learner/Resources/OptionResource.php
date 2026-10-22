<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;

final class OptionResource extends ApiResource
{
    public function __construct(
        public readonly string $label,
        public readonly string $text,
    ) {}

    /**
     * @param  list<array{label: string, text: string}>|null  $options
     * @return list<self>|null
     */
    public static function listFromStored(?array $options): ?array
    {
        return $options === null
            ? null
            : array_map(fn (array $option): self => new self($option['label'], $option['text']), $options);
    }
}
