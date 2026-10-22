<?php

declare(strict_types=1);

namespace Domain\Exam\Readers;

use Domain\Exam\Contracts\Data\ExamVersionSnapshot;
use Domain\Exam\Contracts\Data\OptionData;
use Domain\Exam\Contracts\Data\QuestionGroupSnapshot;
use Domain\Exam\Contracts\Data\QuestionSnapshot;
use Domain\Exam\Contracts\Data\SectionSnapshot;
use Domain\Exam\Contracts\Data\WordLimitSnapshot;
use Domain\Exam\Contracts\Exceptions\PublishedExamNotFound;
use Domain\Exam\Contracts\PublishedExamReader;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use LogicException;

final class EloquentPublishedExamReader implements PublishedExamReader
{
    public function read(int $learnerId, int $examVersionId): ExamVersionSnapshot
    {
        $version = ExamVersion::query()
            ->ownedBy($learnerId)
            ->published()
            ->with('exam', 'sections.groups.questions')
            ->find($examVersionId);

        if ($version === null) {
            throw PublishedExamNotFound::forVersion($examVersionId);
        }

        return new ExamVersionSnapshot(
            examId: $version->exam_id,
            examVersionId: $version->id,
            versionNumber: $version->number,
            title: $version->exam->title,
            module: $version->exam->module,
            skill: $version->exam->skill,
            publishedAt: $version->published_at
                ?? throw new LogicException("Published exam version [{$version->id}] has no publication date."),
            sections: array_values($version->sections->map(self::section(...))->all()),
        );
    }

    private static function section(Section $section): SectionSnapshot
    {
        return new SectionSnapshot(
            id: $section->id,
            position: $section->position,
            title: $section->title,
            passage: $section->passage,
            groups: array_values($section->groups->map(self::group(...))->all()),
        );
    }

    private static function group(QuestionGroup $group): QuestionGroupSnapshot
    {
        return new QuestionGroupSnapshot(
            id: $group->id,
            position: $group->position,
            questionType: $group->question_type,
            instruction: $group->instruction,
            options: self::options($group->options),
            questions: array_values($group->questions->map(fn (Question $question): QuestionSnapshot => self::question($question, $group))->all()),
        );
    }

    private static function question(Question $question, QuestionGroup $group): QuestionSnapshot
    {
        // publish() refuses questions without an answer, so this means corrupted data.
        $answerKey = $question->answer_key
            ?? throw new LogicException("Published question [{$question->id}] has no answer key.");

        return new QuestionSnapshot(
            id: $question->id,
            number: $question->number,
            questionType: $group->question_type,
            prompt: $question->prompt,
            options: self::options($question->options),
            acceptedAnswers: $answerKey->accepted,
            wordLimit: $answerKey->wordLimit === null
                ? null
                : new WordLimitSnapshot($answerKey->wordLimit->maxWords, $answerKey->wordLimit->allowsNumber),
        );
    }

    /**
     * @param  list<array{label: string, text: string}>|null  $options
     * @return list<OptionData>|null
     */
    private static function options(?array $options): ?array
    {
        return $options === null
            ? null
            : array_map(fn (array $option): OptionData => new OptionData($option['label'], $option['text']), $options);
    }
}
