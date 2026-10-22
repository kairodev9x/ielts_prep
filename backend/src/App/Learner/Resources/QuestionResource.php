<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Exam\Models\Question;

/**
 * A question as the owner reviews it, answers included (SPEC US-12).
 */
final class QuestionResource extends ApiResource
{
    /**
     * @param  list<OptionResource>|null  $options
     * @param  list<string>  $acceptedAnswers  empty while the answer is missing
     */
    public function __construct(
        public readonly int $id,
        public readonly int $number,
        public readonly ?string $prompt,
        public readonly ?array $options,
        public readonly array $acceptedAnswers,
    ) {}

    public static function fromModel(Question $question): self
    {
        return new self(
            id: $question->id,
            number: $question->number,
            prompt: $question->prompt,
            options: OptionResource::listFromStored($question->options),
            acceptedAnswers: $question->answer_key->accepted ?? [],
        );
    }
}
