<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Spatie\LaravelData\Data;

/**
 * One passage of a published exam version, with the type of each of its questions.
 */
final class PublishedPassageSnapshot extends Data
{
    /**
     * @param  list<PassageQuestionSnapshot>  $questions  in exam order
     */
    public function __construct(
        public readonly int $examId,
        public readonly string $examTitle,
        public readonly int $examVersionId,
        public readonly int $sectionId,
        public readonly int $position,
        public readonly ?string $title,
        public readonly array $questions,
    ) {}
}
