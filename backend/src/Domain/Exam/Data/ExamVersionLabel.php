<?php

declare(strict_types=1);

namespace Domain\Exam\Data;

use Spatie\LaravelData\Data;

/**
 * How a version is named on a screen listing records of another domain, such as the
 * attempt history (SPEC US-34): its exam and the place of each of its sections.
 */
final class ExamVersionLabel extends Data
{
    /**
     * @param  array<int, SectionLabel>  $sections  by section id
     */
    public function __construct(
        public readonly int $examVersionId,
        public readonly int $examId,
        public readonly string $examTitle,
        public readonly array $sections,
    ) {}

    public function section(?int $sectionId): ?SectionLabel
    {
        return $sectionId === null ? null : $this->sections[$sectionId] ?? null;
    }
}
