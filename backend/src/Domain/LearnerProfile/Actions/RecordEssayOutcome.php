<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Actions;

use Domain\LearnerProfile\Data\RecordEssayOutcomeData;
use Domain\LearnerProfile\Events\CriterionMasteryUpdated;
use Domain\LearnerProfile\Events\CriterionWeaknessIdentified;
use Domain\LearnerProfile\Mastery\CriterionMasteryCalculator;
use Domain\LearnerProfile\Mastery\CriterionWeaknesses;
use Domain\LearnerProfile\Models\CriterionMastery;
use Domain\LearnerProfile\Models\CriterionOutcome;
use Domain\LearnerProfile\Models\LearnerProfile;
use Domain\LearnerProfile\ValueObjects\CriterionAverage;
use Domain\Shared\Enums\WritingCriterion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Remembers the bands of a graded essay and updates the learner's mastery of each Writing
 * criterion (ADR-0011). Recording the same essay twice changes nothing.
 */
final class RecordEssayOutcome
{
    public function __construct(private readonly CriterionMasteryCalculator $calculator) {}

    public function execute(RecordEssayOutcomeData $data): void
    {
        try {
            DB::transaction(fn () => $this->record($data));
        } catch (UniqueConstraintViolationException) {
            // Another worker recorded this essay at the same moment.
        }
    }

    private function record(RecordEssayOutcomeData $data): void
    {
        LearnerProfile::query()->firstOrCreate(['learner_id' => $data->learnerId]);

        if (CriterionOutcome::query()->ownedBy($data->learnerId)->where('submission_id', $data->submissionId)->exists()) {
            return;
        }

        $weakBefore = CriterionWeaknesses::among($this->storedAverages($data->learnerId));

        foreach ($data->criterionBands as $criterion => $band) {
            CriterionOutcome::query()->create([
                'learner_id' => $data->learnerId,
                'submission_id' => $data->submissionId,
                'criterion' => WritingCriterion::from($criterion),
                'band' => $band,
                'occurred_at' => $data->occurredAt,
            ]);
        }

        $averages = [];
        foreach (WritingCriterion::cases() as $criterion) {
            $bands = [];
            foreach (CriterionOutcome::query()->latestOf($data->learnerId, $criterion)->limit($this->calculator->window())->get() as $outcome) {
                $bands[] = $outcome->band;
            }
            $average = $this->calculator->calculate($bands);
            $averages[$criterion->value] = $average;

            CriterionMastery::query()->updateOrCreate(
                ['learner_id' => $data->learnerId, 'criterion' => $criterion],
                ['average_band' => $average->averageBand, 'sample_size' => $average->sampleSize],
            );
            event(new CriterionMasteryUpdated($data->learnerId, $criterion, $average->averageBand, $average->sampleSize));
        }

        foreach (CriterionWeaknesses::among($averages) as $criterion) {
            if (! in_array($criterion, $weakBefore, true)) {
                event(new CriterionWeaknessIdentified($data->learnerId, $criterion, $averages[$criterion->value]->averageBand));
            }
        }
    }

    /**
     * @return array<string, CriterionAverage>
     */
    private function storedAverages(int $learnerId): array
    {
        $averages = [];
        foreach (CriterionMastery::query()->ownedBy($learnerId)->lockForUpdate()->get() as $mastery) {
            $averages[$mastery->criterion->value] = $mastery->toAverage();
        }

        return $averages;
    }
}
