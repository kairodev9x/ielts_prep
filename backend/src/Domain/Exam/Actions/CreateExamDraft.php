<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Contracts\CreatesExamDraft;
use Domain\Exam\Contracts\Data\ExamDraftData;
use Domain\Exam\Contracts\Data\OptionData;
use Domain\Exam\Contracts\Data\QuestionDraftData;
use Domain\Exam\Contracts\Exceptions\InvalidExamDraft;
use Domain\Exam\Events\ExamDraftCreated;
use Domain\Exam\Models\Exam;
use Domain\Exam\States\Draft;
use Domain\Exam\ValueObjects\AnswerKey;
use Domain\Exam\ValueObjects\WordLimit;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Stores a new exam with version 1 as a Draft. Positions follow list order; each
 * answer key takes the word limit stated in its group's instruction.
 */
final class CreateExamDraft implements CreatesExamDraft
{
    public function execute(ExamDraftData $draft): int
    {
        $answerKeys = $this->answerKeysOf($draft);

        return DB::transaction(function () use ($draft, $answerKeys): int {
            $exam = Exam::query()->create([
                'learner_id' => $draft->learnerId,
                'title' => trim($draft->title),
                'module' => $draft->module,
                'skill' => $draft->skill,
            ]);

            $version = $exam->versions()->create([
                'learner_id' => $draft->learnerId,
                'number' => 1,
                'state' => new Draft,
            ]);

            foreach ($draft->sections as $sectionIndex => $sectionData) {
                $section = $version->sections()->create([
                    'learner_id' => $draft->learnerId,
                    'position' => $sectionIndex + 1,
                    'title' => $sectionData->title,
                    'passage' => $sectionData->passage,
                ]);

                foreach ($sectionData->groups as $groupIndex => $groupData) {
                    $group = $section->groups()->create([
                        'learner_id' => $draft->learnerId,
                        'position' => $groupIndex + 1,
                        'question_type' => $groupData->questionType,
                        'instruction' => $groupData->instruction,
                        'options' => self::optionsToArray($groupData->options),
                    ]);

                    foreach ($groupData->questions as $questionData) {
                        $group->questions()->create([
                            'learner_id' => $draft->learnerId,
                            'number' => $questionData->number,
                            'prompt' => $questionData->prompt,
                            'options' => self::optionsToArray($questionData->options),
                            'answer_key' => $answerKeys[$questionData->number],
                        ]);
                    }
                }
            }

            event(new ExamDraftCreated(
                learnerId: $draft->learnerId,
                examId: $exam->id,
                examVersionId: $version->id,
            ));

            return $version->id;
        });
    }

    /**
     * Checks the structure before anything is written.
     *
     * @return array<int, AnswerKey|null> by question number
     *
     * @throws InvalidExamDraft
     */
    private function answerKeysOf(ExamDraftData $draft): array
    {
        if (trim($draft->title) === '') {
            throw InvalidExamDraft::blankTitle();
        }

        if ($draft->sections === []) {
            throw InvalidExamDraft::noSections();
        }

        $answerKeys = [];

        foreach ($draft->sections as $section) {
            foreach ($section->groups as $group) {
                $wordLimit = WordLimit::fromInstruction($group->instruction);

                foreach ($group->questions as $question) {
                    if ($question->number < 1) {
                        throw InvalidExamDraft::invalidQuestionNumber($question->number);
                    }

                    if (array_key_exists($question->number, $answerKeys)) {
                        throw InvalidExamDraft::duplicateQuestionNumber($question->number);
                    }

                    $answerKeys[$question->number] = self::answerKeyFor($question, $wordLimit);
                }
            }
        }

        return $answerKeys;
    }

    private static function answerKeyFor(QuestionDraftData $question, ?WordLimit $wordLimit): ?AnswerKey
    {
        if ($question->acceptedAnswers === []) {
            return null;
        }

        try {
            return new AnswerKey($question->acceptedAnswers, $wordLimit);
        } catch (InvalidArgumentException $exception) {
            throw InvalidExamDraft::invalidAnswer($question->number, $exception->getMessage());
        }
    }

    /**
     * @param  list<OptionData>|null  $options
     * @return list<array{label: string, text: string}>|null
     */
    private static function optionsToArray(?array $options): ?array
    {
        return $options === null
            ? null
            : array_map(fn (OptionData $option): array => ['label' => $option->label, 'text' => $option->text], $options);
    }
}
