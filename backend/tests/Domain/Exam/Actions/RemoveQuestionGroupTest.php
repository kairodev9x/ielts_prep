<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use App\Models\User;
use Domain\Exam\Actions\RemoveQuestionGroup;
use Domain\Exam\Data\RemoveQuestionGroupData;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Domain\Exam\Concerns\WritesBlankDrafts;
use Tests\TestCase;

// SPEC US-12 AC7, ADR-0019.
final class RemoveQuestionGroupTest extends TestCase
{
    use RefreshDatabase;
    use WritesBlankDrafts;

    private ExamVersion $draft;

    protected function setUp(): void
    {
        parent::setUp();
        $this->draft = $this->blankDraft();
    }

    public function test_removes_the_group_with_its_questions(): void
    {
        $group = $this->addGroup($this->draft, 1, 3);
        $questionIds = Question::query()->where('question_group_id', $group->id)->pluck('id')->all();

        $version = $this->remove($group);

        $this->assertSame($this->draft->id, $version->id);
        $this->assertNull(QuestionGroup::query()->find($group->id));
        $this->assertSame(0, Question::query()->whereKey($questionIds)->count());
    }

    public function test_closes_the_gap_in_positions_and_renumbers_the_questions_after_it(): void
    {
        $first = $this->addGroup($this->draft, 1, 2);
        $removed = $this->addGroup($this->draft, 1, 3);
        $third = $this->addGroup($this->draft, 1, 1);
        $fourth = $this->addGroup($this->draft, 1, 2);
        $later = $this->addGroup($this->draft, 2, 1);

        $this->remove($removed);

        $this->assertSame([$first->id, $third->id, $fourth->id], QuestionGroup::query()->where('section_id', $first->section_id)->orderBy('position')->pluck('id')->all());
        $this->assertSame([1, 2, 3], QuestionGroup::query()->where('section_id', $first->section_id)->orderBy('position')->pluck('position')->all());
        $this->assertSame([1, 2], $this->numbersOf($first));
        $this->assertSame([3], $this->numbersOf($third));
        $this->assertSame([4, 5], $this->numbersOf($fourth));
        $this->assertSame([6], $this->numbersOf($later));
    }

    public function test_a_published_version_is_refused(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();
        $group = QuestionGroup::query()->whereIn('section_id', Section::query()->select('id')->where('exam_version_id', $published->id))->firstOrFail();

        try {
            $this->app->make(RemoveQuestionGroup::class)->execute(new RemoveQuestionGroupData($published->learner_id, $group->id));
            $this->fail('A group of a published version was removed.');
        } catch (ExamVersionAlreadyPublished) {
            $this->assertNotNull(QuestionGroup::query()->find($group->id));
            $this->assertSame(40, Question::query()->inVersion($published->id)->count());
        }
    }

    public function test_another_learners_group_is_not_found(): void
    {
        $group = $this->addGroup($this->draft, 1, 1);

        $this->expectException(ModelNotFoundException::class);

        $this->app->make(RemoveQuestionGroup::class)->execute(new RemoveQuestionGroupData(User::factory()->create()->id, $group->id));
    }

    private function remove(QuestionGroup $group): ExamVersion
    {
        return $this->app->make(RemoveQuestionGroup::class)->execute(new RemoveQuestionGroupData($this->draft->learner_id, $group->id));
    }
}
