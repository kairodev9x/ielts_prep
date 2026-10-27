<?php

declare(strict_types=1);

namespace Domain\Assessment\Actions;

use Carbon\CarbonImmutable;
use Domain\Assessment\Data\EssayToGrade;
use Domain\Assessment\Enums\GradingFailure;
use Domain\Assessment\Events\EssayGraded;
use Domain\Assessment\Exceptions\InvalidGradingResponse;
use Domain\Assessment\Grading\EssayGrader;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Assessment\States\Grading;
use Domain\Assessment\States\Submitted;
use Domain\Shared\Exceptions\AiRequestRejected;
use Illuminate\Support\Facades\DB;

/**
 * Grades a submitted essay (ARCHITECTURE: Writing flow). Bad AI output fails the grading
 * for the learner to retry; anything else (network, timeouts) is thrown so the queue retries.
 */
final readonly class GradeEssay
{
    public function __construct(
        private EssayGrader $grader,
        private RecordGradingFailure $recordFailure,
    ) {}

    public function execute(int $submissionId): void
    {
        $submission = $this->claim($submissionId);
        if ($submission === null) {
            return;
        }

        try {
            $result = $this->grader->grade(new EssayToGrade(
                prompt: $submission->prompt,
                essay: $submission->essay,
                wordCount: $submission->word_count,
            ));
        } catch (InvalidGradingResponse $exception) {
            $this->recordFailure->execute($submission->id, GradingFailure::InvalidAiResponse, $exception->getMessage());

            return;
        } catch (AiRequestRejected $exception) {
            $this->recordFailure->execute($submission->id, GradingFailure::GradingError, $exception->getMessage());

            return;
        }

        DB::transaction(function () use ($submission, $result): void {
            $now = CarbonImmutable::now();
            $submission->markAsGraded($result->scores, $result->usage->model, $result->usage->inputTokens, $result->usage->outputTokens, $now);

            $bands = [];
            foreach ($result->scores->scores as $score) {
                $bands[$score->criterion->value] = $score->band->value;
            }
            event(new EssayGraded(
                learnerId: $submission->learner_id,
                submissionId: $submission->id,
                overallBand: $result->scores->overallBand()->value,
                criterionBands: $bands,
                gradedAt: $now,
            ));
        });
    }

    /**
     * Moves a new submission to Grading. Returns null when there is nothing to do: already
     * graded, or failed and waiting for the learner to retry.
     */
    private function claim(int $submissionId): ?WritingSubmission
    {
        return DB::transaction(function () use ($submissionId): ?WritingSubmission {
            $submission = WritingSubmission::query()->lockForUpdate()->findOrFail($submissionId);
            if ($submission->state instanceof Submitted) {
                $submission->startGrading();
            }

            // Grading: first run, a retry started by RetryGrading, or the queue retrying this job.
            return $submission->state instanceof Grading ? $submission : null;
        });
    }
}
