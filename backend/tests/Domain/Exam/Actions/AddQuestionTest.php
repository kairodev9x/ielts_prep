<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use App\Models\User;
use Domain\Exam\Actions\AddQuestion;
use Domain\Exam\Actions\AddQuestionGroup;
use Domain\Exam\Actions\StartBlankExamDraft;
use Domain\Exam\Data\AddQuestionData;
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
final class AddQuestionTest extends TestCase
{
    use RefreshDatabase;

    private ExamVersion $draft;

    protected function setUp(): void
    {
        parent::setUp();
        $learner = User::factory()->create();
        $this->draft = $this->app->make(StartBlankExamDraft::class)->execute(new StartBlankExamDraftData($learner->id, 'My own test', Module::Academic));
    }

    public function test_appends_a_blank_question_and_renumbers_the_rest(): void
    {
        $first = $this->group(passage: 1, count: 2);
        $second = $this->group(passage: 1, count: 2);
        $later = $this->group(passage: 2, count: 1);

        $version = $this->addTo($first);

        $this->assertSame($this->draft->id, $version->id);
        $this->assertSame([1, 2, 3], $this->numbersOf($first));
        $this->assertSame([4, 5], $this->numbersOf($second));
        $this->assertSame([6], $this->numbersOf($later));

        $added = Question::query()->where('question_group_id', $first->id)->where('number', 3)->sole();
        $this->assertNull($added->prompt);
        $this->assertNull($added->options);
        $this->assertNull($added->answer_key);
        $this->assertSame($this->draft->learner_id, $added->learner_id);
    }

    public function test_the_forty_first_question_is_refused(): void
    {
        $group = $this->group(passage: 1, count: 40);

        $this->expectException(TooManyQuestions::class);

        try {
            $this->addTo($group);
        } finally {
            $this->assertSame(40, Question::query()->inVersion($this->draft->id)->count());
        }
    }

    public function test_a_published_version_is_refused(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();
        $group = QuestionGroup::query()->whereIn('section_id', Section::query()->select('id')->where('exam_version_id', $published->id))->firstOrFail();

        $this->expectException(ExamVersionAlreadyPublished::class);

        $this->app->make(AddQuestion::class)->execute(new AddQuestionData($published->learner_id, $group->id));
    }

    public function test_another_learners_group_is_not_found(): void
    {
        $group = $this->group(passage: 1, count: 1);

        $this->expectException(ModelNotFoundException::class);

        $this->app->make(AddQuestion::class)->execute(new AddQuestionData(User::factory()->create()->id, $group->id));
    }

    private function group(int $passage, int $count): QuestionGroup
    {
        $section = Section::query()->where('exam_version_id', $this->draft->id)->where('position', $passage)->firstOrFail();
        $this->app->make(AddQuestionGroup::class)->execute(new AddQuestionGroupData(
            $this->draft->learner_id, $section->id, QuestionType::TrueFalseNotGiven, 'Write TRUE, FALSE or NOT GIVEN.', $count,
        ));

        return QuestionGroup::query()->where('section_id', $section->id)->orderByDesc('position')->firstOrFail();
    }

    private function addTo(QuestionGroup $group): ExamVersion
    {
        return $this->app->make(AddQuestion::class)->execute(new AddQuestionData($this->draft->learner_id, $group->id));
    }

    /**
     * @return list<int>
     */
    private function numbersOf(QuestionGroup $group): array
    {
        return array_values(Question::query()->where('question_group_id', $group->id)->orderBy('number')->pluck('number')->all());
    }
}
