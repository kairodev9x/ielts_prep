<?php

declare(strict_types=1);

namespace Domain\Practice\Actions;

use Carbon\CarbonImmutable;
use Domain\Exam\Contracts\Data\QuestionSnapshot;
use Domain\Exam\Contracts\PublishedExamReader;
use Domain\Practice\Data\SaveAnswerData;
use Domain\Practice\Exceptions\AttemptDeadlinePassed;
use Domain\Practice\Exceptions\AttemptNotInProgress;
use Domain\Practice\Exceptions\QuestionNotInAttempt;
use Domain\Practice\Models\Attempt;
use Domain\Practice\Models\AttemptAnswer;
use Illuminate\Support\Facades\DB;

/**
 * Autosave of one answer (SPEC US-30 AC3). Saving the same answer again changes nothing
 * but its time; a blank answer clears it.
 */
final class SaveAnswer
{
    public function __construct(private readonly PublishedExamReader $exams) {}

    /**
     * @throws AttemptNotInProgress
     * @throws AttemptDeadlinePassed
     * @throws QuestionNotInAttempt
     */
    public function execute(SaveAnswerData $data): AttemptAnswer
    {
        return DB::transaction(function () use ($data): AttemptAnswer {
            // Serialises with submitting, so no answer slips in after the attempt is frozen.
            $attempt = Attempt::query()->ownedBy($data->learnerId)->lockForUpdate()->findOrFail($data->attemptId);
            $attempt->ensureAcceptsAnswers(CarbonImmutable::now());

            $questionIds = array_map(
                fn (QuestionSnapshot $question): int => $question->id,
                $attempt->questionsIn($this->exams->read($data->learnerId, $attempt->exam_version_id)),
            );
            if (! in_array($data->questionId, $questionIds, true)) {
                throw QuestionNotInAttempt::forQuestion($data->questionId, $attempt->id);
            }

            $answer = $data->answer === null ? null : trim($data->answer);

            return AttemptAnswer::query()->updateOrCreate(
                ['attempt_id' => $attempt->id, 'question_id' => $data->questionId],
                ['learner_id' => $data->learnerId, 'answer' => $answer === '' ? null : $answer],
            );
        });
    }
}
