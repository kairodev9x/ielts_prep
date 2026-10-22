<?php

declare(strict_types=1);

namespace Domain\Import\Data;

use Domain\Exam\Contracts\Data\OptionData;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapInputName(SnakeCaseMapper::class)]
final class ExtractedQuestion extends Data
{
    /**
     * @param  list<OptionData>|null  $options
     * @param  list<string>  $acceptedAnswers  empty when the answer pages did not give one
     */
    public function __construct(
        public readonly int $number,
        public readonly ?string $prompt,
        public readonly ?array $options,
        public readonly array $acceptedAnswers,
    ) {}
}
