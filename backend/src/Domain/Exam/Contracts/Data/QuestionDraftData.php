<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Spatie\LaravelData\Data;

final class QuestionDraftData extends Data
{
    /**
     * @param  int  $number  as printed in the exam, unique across the whole version
     * @param  list<OptionData>|null  $options  choices of this question only (single-answer multiple choice)
     * @param  list<string>  $acceptedAnswers  empty when the answer is not known yet; the review screen flags it
     */
    public function __construct(
        public readonly int $number,
        public readonly ?string $prompt = null,
        public readonly ?array $options = null,
        public readonly array $acceptedAnswers = [],
    ) {}
}
