<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts;

use Domain\Exam\Contracts\Data\ExamDraftData;

/**
 * Creates a new exam whose first version is a Draft (used by Import, ADR-0002).
 */
interface CreatesExamDraft
{
    /**
     * @return int id of the new draft exam version
     *
     * @throws Exceptions\InvalidExamDraft when the structure cannot be stored
     */
    public function execute(ExamDraftData $draft): int;
}
