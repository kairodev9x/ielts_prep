<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Domain\Shared\Enums\QuestionType;
use Spatie\LaravelData\Data;

final class PassageQuestionSnapshot extends Data
{
    /**
     * @param  QuestionType  $questionType  from the question's group
     */
    public function __construct(
        public readonly int $id,
        public readonly QuestionType $questionType,
    ) {}
}
