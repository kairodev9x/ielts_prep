<?php

declare(strict_types=1);

namespace Domain\Exam\Data;

use Domain\Exam\Contracts\Data\OptionData;
use Domain\Shared\Enums\QuestionType;
use Spatie\LaravelData\Data;

final class ReviseQuestionGroupData extends Data
{
    /**
     * @param  string  $instruction  its word limit applies to every answer in the group
     * @param  list<OptionData>|null  $options  choices shared by the group
     */
    public function __construct(
        public readonly int $learnerId,
        public readonly int $questionGroupId,
        public readonly QuestionType $questionType,
        public readonly string $instruction,
        public readonly ?array $options,
    ) {}
}
