<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use App\Models\User;
use Domain\Exam\Actions\AddQuestionGroup;
use Domain\Exam\Actions\StartBlankExamDraft;
use Domain\Exam\Data\AddQuestionGroupData;
use Domain\Exam\Data\StartBlankExamDraftData;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Exceptions\TooManyQuestions;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-12 AC7, ADR-0019.
final class AddQuestionGroupTest extends TestCase
{
    use RefreshDatabase;

    private ExamVersion $draft;

    protected function setUp(): void
    {
        parent::setUp();
        $learner = User::factory()->create();
        $this->draft = $this->app->make(StartBlankExamDraft::class)->execute(new StartBlankExamDraftData($learner->id, 'My own test', Module::Academic));
    }

    public function test_adds_a_group_of_blank_questions_to_an_empty_passage(): void
    {
        $this->add(passage: 1, count: 5, type: QuestionType::SentenceCompletion, instruction: 'Complete the sentences. Write NO MORE THAN TWO WORDS.');

        $group = QuestionGroup::query()->where('section_id', $this->passage(1)->id)->sole();
        $this->assertSame(1, $group->position);
        $this->assertSame(QuestionType::SentenceCompletion, $group->question_type);
        $this->assertSame('Complete the sentences. Write NO MORE THAN TWO WORDS.', $group->instruction);
        $this->assertNull($group->options);
        $this->assertSame($this->draft->learner_id, $group->learner_id);

        $questions = $group->questions()->get();
        $this->assertSame([1, 2, 3, 4, 5], $questions->pluck('number')->all());
        foreach ($questions as $question) {
            $this->assertNull($question->prompt);
            $this->assertNull($question->options);
            $this->assertNull($question->answer_key);
            $this->assertSame($this->draft->learner_id, $question->learner_id);
        }
    }

    public function test_a_new_group_goes_after_the_passages_other_groups(): void
    {
        $this->add(passage: 1, count: 2);
        $this->add(passage: 1, count: 3, type: QuestionType::MatchingHeadings);

        $groups = QuestionGroup::query()->where('section_id', $this->passage(1)->id)->orderBy('position')->get();
        $this->assertSame([1, 2], $groups->pluck('position')->all());
        $this->assertSame(QuestionType::MatchingHeadings, $groups[1]?->question_type);
        $this->assertSame([3, 4, 5], $groups[1]?->questions()->pluck('number')->all());
    }

    public function test_questions_of_later_passages_are_renumbered(): void
    {
        $this->add(passage: 2, count: 4);
        $this->add(passage: 1, count: 3);

        $this->assertSame([1, 2, 3], $this->numbersIn(1));
        $this->assertSame([4, 5, 6, 7], $this->numbersIn(2));
    }

    public function test_returns_the_draft(): void
    {
        $version = $this->add(passage: 1, count: 1);

        $this->assertSame($this->draft->id, $version->id);
    }

    public function test_a_draft_can_reach_forty_questions_but_not_more(): void
    {
        $this->add(passage: 1, count: 13);
        $this->add(passage: 2, count: 13);
        $this->add(passage: 3, count: 14);
        $this->assertSame(40, Question::query()->inVersion($this->draft->id)->count());

        try {
            $this->add(passage: 3, count: 1);
            $this->fail('A 41st question was added.');
        } catch (TooManyQuestions $exception) {
            $this->assertSame(['questionCount' => 40, 'adding' => 1, 'maximum' => 40], $exception->details());
        }

        $this->assertSame(3, QuestionGroup::query()->whereIn('section_id', $this->draft->sections()->select('id'))->count());
    }

    public function test_nothing_is_added_when_the_group_would_not_fit(): void
    {
        $this->add(passage: 1, count: 38);

        $this->expectException(TooManyQuestions::class);

        try {
            $this->add(passage: 2, count: 3);
        } finally {
            $this->assertSame([], $this->numbersIn(2));
            $this->assertSame(0, QuestionGroup::query()->where('section_id', $this->passage(2)->id)->count());
        }
    }

    public function test_a_published_version_is_refused(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();
        $section = Section::query()->where('exam_version_id', $published->id)->where('position', 1)->firstOrFail();

        $this->expectException(ExamVersionAlreadyPublished::class);

        $this->app->make(AddQuestionGroup::class)->execute(new AddQuestionGroupData(
            $published->learner_id, $section->id, QuestionType::TrueFalseNotGiven, 'Write TRUE, FALSE or NOT GIVEN.', 1,
        ));
    }

    public function test_another_learners_passage_is_not_found(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->app->make(AddQuestionGroup::class)->execute(new AddQuestionGroupData(
            User::factory()->create()->id, $this->passage(1)->id, QuestionType::TrueFalseNotGiven, 'Write TRUE, FALSE or NOT GIVEN.', 1,
        ));
    }

    private function add(int $passage, int $count, QuestionType $type = QuestionType::TrueFalseNotGiven, string $instruction = 'Write TRUE, FALSE or NOT GIVEN.'): ExamVersion
    {
        return $this->app->make(AddQuestionGroup::class)->execute(new AddQuestionGroupData(
            $this->draft->learner_id, $this->passage($passage)->id, $type, $instruction, $count,
        ));
    }

    private function passage(int $position): Section
    {
        return Section::query()->where('exam_version_id', $this->draft->id)->where('position', $position)->firstOrFail();
    }

    /**
     * @return list<int>
     */
    private function numbersIn(int $passage): array
    {
        return array_values(Question::query()
            ->whereIn('question_group_id', QuestionGroup::query()->select('id')->where('section_id', $this->passage($passage)->id))
            ->orderBy('number')
            ->pluck('number')
            ->all());
    }
}
