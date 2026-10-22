<?php

declare(strict_types=1);

namespace Domain\Import\Data;

use Spatie\LaravelData\Data;

final class ExtractedSection extends Data
{
    /**
     * @param  list<ExtractedQuestionGroup>  $groups
     */
    public function __construct(
        public readonly ?string $title,
        public readonly ?string $passage,
        public readonly array $groups,
    ) {}
}
