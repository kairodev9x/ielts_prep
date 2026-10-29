<?php

declare(strict_types=1);

namespace Domain\Exam\Data;

use Domain\Shared\Enums\QuestionType;
use Spatie\LaravelData\Data;

final class AddQuestionGroupData extends Data
{
    /**
     * @param  string  $instruction  as printed, including any word limit
     * @param  int  $questionCount  blank questions to create in the group, at least 1
     */
    public function __construct(
        public readonly int $learnerId,
        public readonly int $sectionId,
        public readonly QuestionType $questionType,
        public readonly string $instruction,
        public readonly int $questionCount,
    ) {}
}
