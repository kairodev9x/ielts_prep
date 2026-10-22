<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\ValueObjects\WordLimit;

final class QuestionGroupResource extends ApiResource
{
    /**
     * @param  list<OptionResource>|null  $options  choices shared by the group
     * @param  WordLimitResource|null  $wordLimit  read from the instruction; applies to every answer
     * @param  list<QuestionResource>  $questions
     */
    public function __construct(
        public readonly int $id,
        public readonly int $position,
        public readonly QuestionType $questionType,
        public readonly string $instruction,
        public readonly ?array $options,
        public readonly ?WordLimitResource $wordLimit,
        public readonly array $questions,
    ) {}

    public static function fromModel(QuestionGroup $group): self
    {
        $group->loadMissing('questions');

        return new self(
            id: $group->id,
            position: $group->position,
            questionType: $group->question_type,
            instruction: $group->instruction,
            options: OptionResource::listFromStored($group->options),
            wordLimit: WordLimitResource::fromValueObject(WordLimit::fromInstruction($group->instruction)),
            questions: array_values($group->questions->map(fn (Question $question): QuestionResource => QuestionResource::fromModel($question))->all()),
        );
    }
}
