<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Contracts\Data\OptionData;
use Domain\Exam\Data\ReviseQuestionData;
use Domain\Exam\Events\QuestionRevised;
use Domain\Exam\Exceptions\InvalidAnswerKey;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Shared\ValueObjects\AnswerKey;
use Domain\Shared\ValueObjects\WordLimit;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Edits a question's prompt, options and accepted answers while its version is a Draft.
 * Answers must fit the word limit of the group's instruction.
 */
final class ReviseQuestion
{
    public function execute(ReviseQuestionData $data): Question
    {
        return DB::transaction(function () use ($data): Question {
            $question = Question::query()->ownedBy($data->learnerId)->with('group.section')->findOrFail($data->questionId);
            $examVersionId = $question->group->section->exam_version_id;

            ExamVersion::query()->lockForUpdate()->findOrFail($examVersionId)->ensureIsDraft();

            $question->prompt = $data->prompt;
            $question->options = OptionData::listToArray($data->options);
            $question->answer_key = self::answerKeyFor($question, $data->acceptedAnswers);
            $question->save();

            event(new QuestionRevised(
                learnerId: $data->learnerId,
                examVersionId: $examVersionId,
                questionId: $question->id,
            ));

            return $question;
        });
    }

    /**
     * @param  list<string>  $acceptedAnswers
     *
     * @throws InvalidAnswerKey
     */
    private static function answerKeyFor(Question $question, array $acceptedAnswers): ?AnswerKey
    {
        if ($acceptedAnswers === []) {
            return null;
        }

        try {
            return new AnswerKey($acceptedAnswers, WordLimit::fromInstruction($question->group->instruction));
        } catch (InvalidArgumentException $exception) {
            throw InvalidAnswerKey::forQuestion($question->number, $exception->getMessage());
        }
    }
}
