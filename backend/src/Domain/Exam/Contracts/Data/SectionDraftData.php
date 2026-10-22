<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Spatie\LaravelData\Data;

final class SectionDraftData extends Data
{
    /**
     * @param  list<QuestionGroupDraftData>  $groups  in exam order
     */
    public function __construct(
        public readonly ?string $title,
        public readonly ?string $passage,
        public readonly array $groups,
    ) {}
}
