<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\Exam\Contracts\Data\QuestionGroupSnapshot;
use Domain\Exam\Contracts\Data\QuestionSnapshot;
use Domain\Practice\Data\AttemptSheet;
use Domain\Practice\Enums\AttemptMode;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\QuestionType;
use LogicException;

/**
 * S-31: score, band and every question with its accepted answers. Only built for a
 * scored attempt.
 */
final class AttemptResultResource extends ApiResource
{
    /**
     * @param  float|null  $band  Test mode only (SPEC US-32 AC1)
     * @param  list<QuestionResultResource>  $questions  in exam order
     * @param  list<QuestionTypeResultResource>  $byQuestionType  in order of first appearance
     */
    public function __construct(
        public readonly int $id,
        public readonly int $examVersionId,
        public readonly string $examTitle,
        public readonly Module $module,
        public readonly AttemptMode $mode,
        public readonly int $rawScore,
        public readonly int $questionCount,
        public readonly ?float $band,
        public readonly CarbonImmutable $submittedAt,
        public readonly array $questions,
        public readonly array $byQuestionType,
    ) {}

    public static function fromSheet(AttemptSheet $sheet): self
    {
        $attempt = $sheet->attempt;
        $answers = $attempt->answers->keyBy('question_id');

        $questions = [];
        /** @var array<string, array{correct: int, total: int}> $byType */
        $byType = [];
        foreach ($sheet->sections() as $section) {
            foreach ($section->groups as $group) {
                foreach ($group->questions as $question) {
                    $saved = $answers->get($question->id);
                    $isCorrect = $saved->is_correct ?? false;
                    $questions[] = new QuestionResultResource(
                        questionId: $question->id,
                        number: $question->number,
                        sectionId: $section->id,
                        questionType: $question->questionType,
                        prompt: $question->prompt,
                        answer: $saved?->answer,
                        isCorrect: $isCorrect,
                        acceptedAnswers: self::acceptedAnswers($group, $question),
                    );

                    $type = $question->questionType->value;
                    $byType[$type] ??= ['correct' => 0, 'total' => 0];
                    $byType[$type]['total']++;
                    $byType[$type]['correct'] += $isCorrect ? 1 : 0;
                }
            }
        }

        // Keys keep insertion order: types appear as they first do in the exam.
        $byQuestionType = [];
        foreach ($byType as $type => $counts) {
            $byQuestionType[] = new QuestionTypeResultResource(QuestionType::from($type), $counts['correct'], $counts['total']);
        }

        return new self(
            id: $attempt->id,
            examVersionId: $attempt->exam_version_id,
            examTitle: $sheet->exam->title,
            module: $sheet->exam->module,
            mode: $attempt->mode,
            rawScore: $attempt->raw_score ?? throw new LogicException('A result needs a scored attempt.'),
            questionCount: $attempt->question_count ?? throw new LogicException('A result needs a scored attempt.'),
            band: $attempt->band?->value,
            submittedAt: $attempt->submitted_at ?? throw new LogicException('A result needs a submitted attempt.'),
            questions: $questions,
            byQuestionType: $byQuestionType,
        );
    }

    /**
     * "Choose TWO" letters count in either order (ADR-0005), so each question of the
     * group shows all of them rather than the one stored on its number.
     *
     * @return list<string>
     */
    private static function acceptedAnswers(QuestionGroupSnapshot $group, QuestionSnapshot $question): array
    {
        if ($group->questionType !== QuestionType::MultipleChoiceMulti) {
            return $question->answerKey->accepted;
        }

        $letters = [];
        foreach ($group->questions as $member) {
            array_push($letters, ...$member->answerKey->accepted);
        }

        return array_values(array_unique($letters));
    }
}
