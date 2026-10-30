<?php

declare(strict_types=1);

namespace Domain\Assessment\Actions;

use Domain\Assessment\Models\WritingSubmission;

/** Deletes every essay of a learner whose account is deleted (ADR-0020). */
final class EraseWritingSubmissionsOf
{
    public function execute(int $learnerId): void
    {
        WritingSubmission::query()->ownedBy($learnerId)->delete();
    }
}
