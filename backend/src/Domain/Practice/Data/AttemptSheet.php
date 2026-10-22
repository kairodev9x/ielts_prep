<?php

declare(strict_types=1);

namespace Domain\Practice\Data;

use Domain\Exam\Contracts\Data\ExamVersionSnapshot;
use Domain\Exam\Contracts\Data\QuestionSnapshot;
use Domain\Exam\Contracts\Data\SectionSnapshot;
use Domain\Practice\Models\Attempt;

/**
 * An attempt with the exam it is taken on, its answers loaded. The snapshot includes
 * the answer keys: whoever shows it before the attempt is scored must leave them out.
 */
final readonly class AttemptSheet
{
    public function __construct(
        public Attempt $attempt,
        public ExamVersionSnapshot $exam,
    ) {}

    /**
     * The sections the attempt covers: one in Practice mode, all in Test mode.
     *
     * @return list<SectionSnapshot>
     */
    public function sections(): array
    {
        return array_values(array_filter(
            $this->exam->sections,
            fn (SectionSnapshot $section): bool => $this->attempt->section_id === null || $section->id === $this->attempt->section_id,
        ));
    }

    /**
     * @return list<QuestionSnapshot>
     */
    public function questions(): array
    {
        return $this->attempt->questionsIn($this->exam);
    }
}
