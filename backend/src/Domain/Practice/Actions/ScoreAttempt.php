<?php

declare(strict_types=1);

namespace Domain\Practice\Actions;

use Carbon\CarbonImmutable;
use Domain\Exam\Contracts\PublishedExamReader;
use Domain\Practice\Enums\AttemptMode;
use Domain\Practice\Events\AttemptScored;
use Domain\Practice\Events\Data\QuestionResult;
use Domain\Practice\Models\Attempt;
use Domain\Practice\Models\AttemptAnswer;
use Domain\Practice\Scoring\BandConverter;
use Domain\Practice\Scoring\ScoringPolicyResolver;
use Domain\Practice\States\Submitted;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Marks every question of a submitted attempt, stores the raw score (and the band in
 * Test mode) and reports each question's result. Unanswered questions are wrong and
 * get an answer row too, so results and statistics see every question.
 */
final class ScoreAttempt
{
    public function __construct(
        private readonly PublishedExamReader $exams,
        private readonly ScoringPolicyResolver $policies,
        private readonly BandConverter $bands,
    ) {}

    public function execute(int $attemptId): Attempt
    {
        return DB::transaction(function () use ($attemptId): Attempt {
            $attempt = Attempt::query()->lockForUpdate()->findOrFail($attemptId);
            if (! $attempt->state instanceof Submitted) {
                throw new LogicException("Attempt [{$attempt->id}] must be submitted before it is scored.");
            }

            $exam = $this->exams->read($attempt->learner_id, $attempt->exam_version_id);
            $saved = $attempt->answers()->get()->keyBy('question_id');
            $answers = [];
            foreach ($saved as $row) {
                if ($row->answer !== null) {
                    $answers[$row->question_id] = $row->answer;
                }
            }

            $results = [];
            foreach ($attempt->groupsIn($exam) as $group) {
                $marks = $this->policies->for($group->questionType)->score($group, $answers);

                foreach ($group->questions as $question) {
                    $isCorrect = $marks[$question->id] ?? false;

                    AttemptAnswer::query()->updateOrCreate(
                        ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                        ['learner_id' => $attempt->learner_id, 'is_correct' => $isCorrect],
                    );

                    $results[] = new QuestionResult(
                        questionId: $question->id,
                        questionType: $question->questionType,
                        isCorrect: $isCorrect,
                        answeredAt: isset($answers[$question->id]) ? $saved->get($question->id)?->updated_at : null,
                    );
                }
            }

            $rawScore = count(array_filter($results, fn (QuestionResult $result): bool => $result->isCorrect));
            // A band only means something for the whole test (SPEC US-32 AC1).
            $band = $attempt->mode === AttemptMode::Test
                ? $this->bands->convert($exam->module, $exam->skill, $rawScore)
                : null;

            $now = CarbonImmutable::now();
            $attempt->markAsScored($rawScore, count($results), $band, $now);

            event(new AttemptScored(
                learnerId: $attempt->learner_id,
                attemptId: $attempt->id,
                examVersionId: $attempt->exam_version_id,
                mode: $attempt->mode->value,
                rawScore: $rawScore,
                questionCount: count($results),
                band: $band === null ? null : (string) $band,
                results: $results,
                scoredAt: $now,
            ));

            return $attempt;
        });
    }
}
