<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use App\Models\User;
use Domain\Exam\Actions\RemoveQuestion;
use Domain\Exam\Data\RemoveQuestionData;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Domain\Exam\Concerns\WritesBlankDrafts;
use Tests\TestCase;

// SPEC US-12 AC7, ADR-0019.
final class RemoveQuestionTest extends TestCase
{
    use RefreshDatabase;
    use WritesBlankDrafts;

    private ExamVersion $draft;

    protected function setUp(): void
    {
        parent::setUp();
        $this->draft = $this->blankDraft();
    }

    public function test_removes_the_question_and_renumbers_the_ones_after_it(): void
    {
        $first = $this->addGroup($this->draft, 1, 3);
        $later = $this->addGroup($this->draft, 2, 2);
        $kept = Question::query()->where('question_group_id', $first->id)->orderBy('number')->pluck('id')->all();

        $version = $this->remove($this->question($first, 2));

        $this->assertSame($this->draft->id, $version->id);
        $this->assertNull(Question::query()->find($kept[1]));
        $this->assertSame([$kept[0], $kept[2]], Question::query()->where('question_group_id', $first->id)->orderBy('number')->pluck('id')->all());
        $this->assertSame([1, 2], $this->numbersOf($first));
        $this->assertSame([3, 4], $this->numbersOf($later));
    }

    public function test_the_group_stays_when_its_last_question_goes(): void
    {
        $group = $this->addGroup($this->draft, 1, 1);

        $this->remove($this->question($group, 1));

        $this->assertNotNull(QuestionGroup::query()->find($group->id));
        $this->assertSame([], $this->numbersOf($group));
    }

    public function test_a_published_version_is_refused(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();
        $question = Question::query()->inVersion($published->id)->where('number', 1)->firstOrFail();

        try {
            $this->app->make(RemoveQuestion::class)->execute(new RemoveQuestionData($published->learner_id, $question->id));
            $this->fail('A question of a published version was removed.');
        } catch (ExamVersionAlreadyPublished) {
            $this->assertNotNull(Question::query()->find($question->id));
        }
    }

    public function test_another_learners_question_is_not_found(): void
    {
        $question = $this->question($this->addGroup($this->draft, 1, 1), 1);

        $this->expectException(ModelNotFoundException::class);

        $this->app->make(RemoveQuestion::class)->execute(new RemoveQuestionData(User::factory()->create()->id, $question->id));
    }

    private function question(QuestionGroup $group, int $nth): Question
    {
        return Question::query()->where('question_group_id', $group->id)->orderBy('number')->skip($nth - 1)->firstOrFail();
    }

    private function remove(Question $question): ExamVersion
    {
        return $this->app->make(RemoveQuestion::class)->execute(new RemoveQuestionData($this->draft->learner_id, $question->id));
    }
}
