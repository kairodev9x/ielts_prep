<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Exam\Contracts\Data\QuestionSnapshot;

/**
 * A question as the learner sees it while answering: never its answer key.
 */
final class AttemptQuestionResource extends ApiResource
{
    /**
     * @param  list<OptionResource>|null  $options
     */
    public function __construct(
        public readonly int $id,
        public readonly int $number,
        public readonly ?string $prompt,
        public readonly ?array $options,
    ) {}

    public static function fromSnapshot(QuestionSnapshot $question): self
    {
        return new self(
            id: $question->id,
            number: $question->number,
            prompt: $question->prompt,
            options: OptionResource::listFromData($question->options),
        );
    }
}
