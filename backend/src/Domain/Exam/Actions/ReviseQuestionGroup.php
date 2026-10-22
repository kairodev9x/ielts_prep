<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Contracts\Data\OptionData;
use Domain\Exam\Data\ReviseQuestionGroupData;
use Domain\Exam\Exceptions\InvalidAnswerKey;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Shared\ValueObjects\AnswerKey;
use Domain\Shared\ValueObjects\WordLimit;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Edits a group's type, instruction and shared options while its version is a Draft.
 * The instruction states the word limit, so every answer of the group is re-checked
 * against it; nothing is saved if any answer no longer fits.
 */
final class ReviseQuestionGroup
{
    public function execute(ReviseQuestionGroupData $data): QuestionGroup
    {
        return DB::transaction(function () use ($data): QuestionGroup {
            $group = QuestionGroup::query()->ownedBy($data->learnerId)->with('section', 'questions')->findOrFail($data->questionGroupId);

            ExamVersion::query()->lockForUpdate()->findOrFail($group->section->exam_version_id)->ensureIsDraft();

            $wordLimit = WordLimit::fromInstruction($data->instruction);
            $answerKeys = $this->answerKeysWithin($group, $wordLimit);

            $group->question_type = $data->questionType;
            $group->instruction = $data->instruction;
            $group->options = OptionData::listToArray($data->options);
            $group->save();

            foreach ($group->questions as $question) {
                $question->answer_key = $answerKeys[$question->id];
                $question->save();
            }

            return $group;
        });
    }

    /**
     * @return array<int, AnswerKey|null> by question id
     *
     * @throws InvalidAnswerKey listing every question whose answer is too long
     */
    private function answerKeysWithin(QuestionGroup $group, ?WordLimit $wordLimit): array
    {
        $answerKeys = [];
        $tooLong = [];

        foreach ($group->questions as $question) {
            try {
                $answerKeys[$question->id] = self::withWordLimit($question, $wordLimit);
            } catch (InvalidArgumentException) {
                $tooLong[] = $question->number;
            }
        }

        if ($tooLong !== []) {
            throw InvalidAnswerKey::longerThanNewWordLimit($tooLong);
        }

        return $answerKeys;
    }

    private static function withWordLimit(Question $question, ?WordLimit $wordLimit): ?AnswerKey
    {
        return $question->answer_key === null ? null : new AnswerKey($question->answer_key->accepted, $wordLimit);
    }
}
