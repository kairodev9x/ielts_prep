<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Spatie\LaravelData\Data;

final class SectionSnapshot extends Data
{
    /**
     * @param  list<QuestionGroupSnapshot>  $groups  in exam order
     */
    public function __construct(
        public readonly int $id,
        public readonly int $position,
        public readonly ?string $title,
        public readonly ?string $passage,
        public readonly array $groups,
    ) {}
}
