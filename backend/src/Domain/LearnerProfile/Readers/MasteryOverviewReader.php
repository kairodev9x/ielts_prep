<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Readers;

use Domain\LearnerProfile\Data\MasteryOverview;
use Domain\LearnerProfile\Data\QuestionTypeStanding;
use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Domain\Shared\Enums\QuestionType;

/**
 * SPEC US-50 AC1–AC3: mastery of every Reading question type and the weaknesses.
 */
final class MasteryOverviewReader
{
    public function read(int $learnerId): MasteryOverview
    {
        $stored = QuestionTypeMastery::query()->ownedBy($learnerId)->get()->keyBy(
            fn (QuestionTypeMastery $mastery): string => $mastery->question_type->value,
        );

        $standings = array_map(
            fn (QuestionType $type): QuestionTypeStanding => new QuestionTypeStanding($type, $stored->get($type->value)?->toMastery()),
            QuestionType::cases(),
        );

        $weaknesses = array_values(array_filter(
            $standings,
            fn (QuestionTypeStanding $standing): bool => $standing->mastery?->isWeakness() ?? false,
        ));
        usort($weaknesses, fn (QuestionTypeStanding $a, QuestionTypeStanding $b): int => ($a->mastery->value ?? 0.0) <=> ($b->mastery->value ?? 0.0));

        return new MasteryOverview($standings, $weaknesses);
    }
}
