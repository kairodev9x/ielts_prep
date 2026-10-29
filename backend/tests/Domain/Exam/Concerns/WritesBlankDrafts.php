<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Concerns;

use App\Models\User;
use Domain\Exam\Actions\AddQuestionGroup;
use Domain\Exam\Actions\StartBlankExamDraft;
use Domain\Exam\Data\AddQuestionGroupData;
use Domain\Exam\Data\StartBlankExamDraftData;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\QuestionType;

/**
 * A draft written by hand (SPEC US-13): three empty passages, filled with groups of
 * blank questions through the real actions.
 */
trait WritesBlankDrafts
{
    private function blankDraft(): ExamVersion
    {
        return $this->app->make(StartBlankExamDraft::class)->execute(
            new StartBlankExamDraftData(User::factory()->create()->id, 'My own test', Module::Academic),
        );
    }

    private function passageOf(ExamVersion $draft, int $position): Section
    {
        return Section::query()->where('exam_version_id', $draft->id)->where('position', $position)->firstOrFail();
    }

    /**
     * Adds a group of blank questions at the end of the passage.
     */
    private function addGroup(
        ExamVersion $draft,
        int $passage,
        int $count,
        QuestionType $type = QuestionType::TrueFalseNotGiven,
        string $instruction = 'Write TRUE, FALSE or NOT GIVEN.',
    ): QuestionGroup {
        $section = $this->passageOf($draft, $passage);
        $this->app->make(AddQuestionGroup::class)->execute(
            new AddQuestionGroupData($draft->learner_id, $section->id, $type, $instruction, $count),
        );

        return QuestionGroup::query()->where('section_id', $section->id)->orderByDesc('position')->firstOrFail();
    }

    /**
     * @return list<int>
     */
    private function numbersOf(QuestionGroup $group): array
    {
        $numbers = [];
        foreach (Question::query()->where('question_group_id', $group->id)->orderBy('number')->get() as $question) {
            $numbers[] = $question->number;
        }

        return $numbers;
    }
}
