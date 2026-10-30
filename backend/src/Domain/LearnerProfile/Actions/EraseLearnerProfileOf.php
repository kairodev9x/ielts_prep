<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Actions;

use Domain\LearnerProfile\Models\CriterionMastery;
use Domain\LearnerProfile\Models\CriterionOutcome;
use Domain\LearnerProfile\Models\LearnerProfile;
use Domain\LearnerProfile\Models\QuestionOutcome;
use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Illuminate\Support\Facades\DB;

/** Deletes the profile, outcomes and masteries of a learner whose account is deleted (ADR-0020). */
final class EraseLearnerProfileOf
{
    public function execute(int $learnerId): void
    {
        DB::transaction(function () use ($learnerId): void {
            QuestionOutcome::query()->ownedBy($learnerId)->delete();
            QuestionTypeMastery::query()->ownedBy($learnerId)->delete();
            CriterionOutcome::query()->ownedBy($learnerId)->delete();
            CriterionMastery::query()->ownedBy($learnerId)->delete();
            LearnerProfile::query()->ownedBy($learnerId)->delete();
        });
    }
}
