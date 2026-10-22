<?php

declare(strict_types=1);

namespace Domain\Import\Data;

use Domain\Exam\Contracts\Data\OptionData;
use Domain\Shared\Enums\QuestionType;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapInputName(SnakeCaseMapper::class)]
final class ExtractedQuestionGroup extends Data
{
    /**
     * @param  list<OptionData>|null  $options
     * @param  list<ExtractedQuestion>  $questions
     */
    public function __construct(
        public readonly QuestionType $questionType,
        public readonly string $instruction,
        public readonly ?array $options,
        public readonly array $questions,
    ) {}
}
