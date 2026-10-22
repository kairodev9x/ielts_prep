<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Exam\Contracts\Data\QuestionGroupSnapshot;
use Domain\Exam\Contracts\Data\QuestionSnapshot;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\ValueObjects\WordLimit;

final class AttemptGroupResource extends ApiResource
{
    /**
     * @param  list<OptionResource>|null  $options  choices shared by the group
     * @param  WordLimitResource|null  $wordLimit  shown next to typed answers (SPEC US-30 AC2)
     * @param  list<AttemptQuestionResource>  $questions
     */
    public function __construct(
        public readonly int $id,
        public readonly QuestionType $questionType,
        public readonly string $instruction,
        public readonly ?array $options,
        public readonly ?WordLimitResource $wordLimit,
        public readonly array $questions,
    ) {}

    public static function fromSnapshot(QuestionGroupSnapshot $group): self
    {
        return new self(
            id: $group->id,
            questionType: $group->questionType,
            instruction: $group->instruction,
            options: OptionResource::listFromData($group->options),
            wordLimit: WordLimitResource::fromValueObject(WordLimit::fromInstruction($group->instruction)),
            questions: array_map(fn (QuestionSnapshot $question): AttemptQuestionResource => AttemptQuestionResource::fromSnapshot($question), $group->questions),
        );
    }
}
