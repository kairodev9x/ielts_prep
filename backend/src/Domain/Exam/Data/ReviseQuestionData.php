<?php

declare(strict_types=1);

namespace Domain\Exam\Data;

use Domain\Exam\Contracts\Data\OptionData;
use Spatie\LaravelData\Data;

final class ReviseQuestionData extends Data
{
    /**
     * @param  list<OptionData>|null  $options  choices of this question only
     * @param  list<string>  $acceptedAnswers  empty clears the answer
     */
    public function __construct(
        public readonly int $learnerId,
        public readonly int $questionId,
        public readonly ?string $prompt,
        public readonly ?array $options,
        public readonly array $acceptedAnswers,
    ) {}
}
