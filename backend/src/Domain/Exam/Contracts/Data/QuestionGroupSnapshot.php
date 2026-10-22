<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Domain\Shared\Enums\QuestionType;
use Spatie\LaravelData\Data;

final class QuestionGroupSnapshot extends Data
{
    /**
     * @param  list<OptionData>|null  $options  choices shared by the group
     * @param  list<QuestionSnapshot>  $questions  by number
     */
    public function __construct(
        public readonly int $id,
        public readonly int $position,
        public readonly QuestionType $questionType,
        public readonly string $instruction,
        public readonly ?array $options,
        public readonly array $questions,
    ) {}
}
