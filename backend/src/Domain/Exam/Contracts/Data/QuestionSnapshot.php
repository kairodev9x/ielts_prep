<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Domain\Shared\Enums\QuestionType;
use Domain\Shared\ValueObjects\AnswerKey;
use Spatie\LaravelData\Data;

/**
 * Everything needed to show and score one question (ADR-0005, ADR-0017): score with
 * `$question->answerKey->accepts($answer)`. The answer key must never reach the learner
 * before the attempt is submitted.
 */
final class QuestionSnapshot extends Data
{
    /**
     * @param  QuestionType  $questionType  from the question's group, so a scoring policy can be chosen per question
     * @param  list<OptionData>|null  $options  choices of this question only
     */
    public function __construct(
        public readonly int $id,
        public readonly int $number,
        public readonly QuestionType $questionType,
        public readonly ?string $prompt,
        public readonly ?array $options,
        public readonly AnswerKey $answerKey,
    ) {}
}
