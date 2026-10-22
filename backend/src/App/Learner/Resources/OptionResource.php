<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Exam\Contracts\Data\OptionData;

final class OptionResource extends ApiResource
{
    public function __construct(
        public readonly string $label,
        public readonly string $text,
    ) {}

    /**
     * @param  list<OptionData>|null  $options
     * @return list<self>|null
     */
    public static function listFromData(?array $options): ?array
    {
        return $options === null
            ? null
            : array_map(fn (OptionData $option): self => new self($option->label, $option->text), $options);
    }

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
