<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Actions;

use Domain\LearnerProfile\Data\RecordAttemptOutcomesData;
use Domain\LearnerProfile\Events\QuestionTypeMasteryUpdated;
use Domain\LearnerProfile\Events\WeaknessIdentified;
use Domain\LearnerProfile\Mastery\MasteryCalculator;
use Domain\LearnerProfile\Models\LearnerProfile;
use Domain\LearnerProfile\Models\QuestionOutcome;
use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Remembers how the learner did on each question of a scored attempt and updates the
 * mastery of every question type it touched (ADR-0011). Recording the same attempt
 * twice changes nothing.
 */
final class RecordAttemptOutcomes
{
    public function __construct(private readonly MasteryCalculator $calculator) {}

    public function execute(RecordAttemptOutcomesData $data): void
    {
        try {
            DB::transaction(fn () => $this->record($data));
        } catch (UniqueConstraintViolationException) {
            // Another worker recorded this attempt at the same moment.
        }
    }

    private function record(RecordAttemptOutcomesData $data): void
    {
        LearnerProfile::query()->firstOrCreate(['learner_id' => $data->learnerId]);

        if (QuestionOutcome::query()->ownedBy($data->learnerId)->where('attempt_id', $data->attemptId)->exists()) {
            return;
        }

        $types = [];
        foreach ($data->results as $result) {
            QuestionOutcome::query()->create([
                'learner_id' => $data->learnerId,
                'attempt_id' => $data->attemptId,
                'question_id' => $result->questionId,
                'question_type' => $result->questionType,
                'is_correct' => $result->isCorrect,
                'occurred_at' => $data->occurredAt,
            ]);
            $types[$result->questionType->value] = $result->questionType;
        }

        foreach ($types as $type) {
            $this->updateMastery($data->learnerId, $type);
        }
    }

    private function updateMastery(int $learnerId, QuestionType $type): void
    {
        $outcomes = [];
        foreach (QuestionOutcome::query()->latestOfType($learnerId, $type)->limit($this->calculator->window())->get() as $outcome) {
            $outcomes[] = $outcome->is_correct;
        }
        $mastery = $this->calculator->calculate($outcomes);

        $stored = QuestionTypeMastery::query()
            ->ownedBy($learnerId)
            ->where('question_type', $type)
            ->lockForUpdate()
            ->first();
        $wasWeakness = $stored?->toMastery()->isWeakness() ?? false;

        QuestionTypeMastery::query()->updateOrCreate(
            ['learner_id' => $learnerId, 'question_type' => $type],
            ['mastery' => $mastery->value, 'sample_size' => $mastery->sampleSize],
        );

        event(new QuestionTypeMasteryUpdated($learnerId, $type, $mastery->value, $mastery->sampleSize));
        if ($mastery->isWeakness() && ! $wasWeakness) {
            event(new WeaknessIdentified($learnerId, $type, $mastery->value, $mastery->sampleSize));
        }
    }
}
