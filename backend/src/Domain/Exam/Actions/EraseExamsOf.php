<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Models\Exam;

/**
 * Deletes every exam of a learner whose account is deleted (ADR-0020). Versions,
 * sections, groups and questions follow their exam (cascade), published ones included:
 * immutability (ADR-0003) protects their content, not their owner's right to erase it.
 */
final class EraseExamsOf
{
    public function execute(int $learnerId): void
    {
        Exam::query()->ownedBy($learnerId)->delete();
    }
}
