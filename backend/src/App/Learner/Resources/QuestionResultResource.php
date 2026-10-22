<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Shared\Enums\QuestionType;

/**
 * One question of a scored attempt (SPEC US-32 AC2): the learner's answer next to the
 * accepted ones.
 */
final class QuestionResultResource extends ApiResource
{
    /**
     * @param  string|null  $answer  null when left blank
     * @param  list<string>  $acceptedAnswers
     */
    public function __construct(
        public readonly int $questionId,
        public readonly int $number,
        public readonly int $sectionId,
        public readonly QuestionType $questionType,
        public readonly ?string $prompt,
        public readonly ?string $answer,
        public readonly bool $isCorrect,
        public readonly array $acceptedAnswers,
    ) {}
}
