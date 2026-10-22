<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\Skill;
use Spatie\LaravelData\Data;

/**
 * The full structure of a new exam, e.g. what Import extracted from a PDF (ADR-0002).
 * It may be incomplete: missing questions or answers are fixed during review.
 */
final class ExamDraftData extends Data
{
    /**
     * @param  list<SectionDraftData>  $sections  in exam order (Passage 1, 2, 3)
     */
    public function __construct(
        public readonly int $learnerId,
        public readonly string $title,
        public readonly Module $module,
        public readonly Skill $skill,
        public readonly array $sections,
    ) {}
}
