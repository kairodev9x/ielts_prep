<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Domain\Shared\Enums\QuestionType;
use Spatie\LaravelData\Data;

final class QuestionGroupDraftData extends Data
{
    /**
     * @param  string  $instruction  as printed, including any word limit ("NO MORE THAN TWO WORDS")
     * @param  list<QuestionDraftData>  $questions
     * @param  list<OptionData>|null  $options  choices shared by the group (list of headings, "choose TWO")
     */
    public function __construct(
        public readonly QuestionType $questionType,
        public readonly string $instruction,
        public readonly array $questions,
        public readonly ?array $options = null,
    ) {}
}
