<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Domain\Shared\Enums\QuestionType;
use Spatie\LaravelData\Data;

/**
 * Everything needed to show and score one question (ADR-0005). The answers are for
 * scoring only and must never reach the learner before the attempt is submitted.
 */
final class QuestionSnapshot extends Data
{
    /**
     * @param  QuestionType  $questionType  from the question's group, so a scoring policy can be chosen per question
     * @param  list<OptionData>|null  $options  choices of this question only
     * @param  non-empty-list<string>  $acceptedAnswers
     */
    public function __construct(
        public readonly int $id,
        public readonly int $number,
        public readonly QuestionType $questionType,
        public readonly ?string $prompt,
        public readonly ?array $options,
        public readonly array $acceptedAnswers,
        public readonly ?WordLimitSnapshot $wordLimit,
    ) {}
}
