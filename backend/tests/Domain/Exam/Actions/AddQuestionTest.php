<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use App\Models\User;
use Domain\Exam\Actions\AddQuestion;
use Domain\Exam\Data\AddQuestionData;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Exceptions\TooManyQuestions;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Domain\Exam\Concerns\WritesBlankDrafts;
use Tests\TestCase;

// SPEC US-12 AC7, ADR-0019.
final class AddQuestionTest extends TestCase
{
    use RefreshDatabase;
    use WritesBlankDrafts;

    private ExamVersion $draft;

    protected function setUp(): void
    {
        parent::setUp();
        $this->draft = $this->blankDraft();
    }

    public function test_appends_a_blank_question_and_renumbers_the_rest(): void
    {
        $first = $this->addGroup($this->draft, 1, 2);
        $second = $this->addGroup($this->draft, 1, 2);
        $later = $this->addGroup($this->draft, 2, 1);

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
        $group = $this->addGroup($this->draft, 1, 40);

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
        $group = $this->addGroup($this->draft, 1, 1);

        $this->expectException(ModelNotFoundException::class);

        $this->app->make(AddQuestion::class)->execute(new AddQuestionData(User::factory()->create()->id, $group->id));
    }

    private function addTo(QuestionGroup $group): ExamVersion
    {
        return $this->app->make(AddQuestion::class)->execute(new AddQuestionData($this->draft->learner_id, $group->id));
    }
}
