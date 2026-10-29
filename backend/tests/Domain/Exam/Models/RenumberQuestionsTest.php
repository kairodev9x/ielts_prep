<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Models;

use Carbon\CarbonImmutable;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Exam\States\Published;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// ADR-0019: in a draft, a question's number is its place in the test.
final class RenumberQuestionsTest extends TestCase
{
    use RefreshDatabase;

    private ExamVersion $version;

    protected function setUp(): void
    {
        parent::setUp();
        $this->version = ExamVersion::factory()->create();
    }

    public function test_numbers_follow_passage_then_group_then_order_in_the_group(): void
    {
        // Created out of order on purpose: the second passage first, the later group first.
        $second = $this->section(2);
        $first = $this->section(1);
        $later = $this->group($first, 2, [7, 30]);
        $earlier = $this->group($first, 1, [14]);
        $inSecond = $this->group($second, 1, [1, 2]);

        $this->version->renumberQuestions();

        $this->assertSame([1], $this->numbersOf($earlier));
        $this->assertSame([2, 3], $this->numbersOf($later));
        $this->assertSame([4, 5], $this->numbersOf($inSecond));
    }

    public function test_keeps_the_order_inside_a_group(): void
    {
        $group = $this->group($this->section(1), 1, [3, 9, 20]);
        $ids = Question::query()->where('question_group_id', $group->id)->orderBy('number')->pluck('id')->all();

        $this->version->renumberQuestions();

        $this->assertSame($ids, Question::query()->where('question_group_id', $group->id)->orderBy('number')->pluck('id')->all());
        $this->assertSame([1, 2, 3], $this->numbersOf($group));
    }

    public function test_questions_moving_up_never_take_a_number_still_in_use(): void
    {
        $section = $this->section(1);
        $this->group($section, 1, [1]);
        // Must become 2, 3, 4: writing 1 → 2 first would collide with the 2 still there.
        $group = $this->group($section, 2, [1, 2, 3]);

        $this->version->renumberQuestions();

        $this->assertSame([2, 3, 4], $this->numbersOf($group));
    }

    public function test_questions_moving_down_never_take_a_number_still_in_use(): void
    {
        // Must become 1, 2, 3: writing 4 → 3 first would collide with the 3 still there.
        $group = $this->group($this->section(1), 1, [2, 3, 4]);

        $this->version->renumberQuestions();

        $this->assertSame([1, 2, 3], $this->numbersOf($group));
    }

    public function test_a_group_can_have_questions_moving_both_ways(): void
    {
        $section = $this->section(1);
        $this->group($section, 1, [1, 2]);
        // 1 → 3 and 2 → 4 move up, 10 → 5 and 11 → 6 move down.
        $group = $this->group($section, 2, [1, 2, 10, 11]);

        $this->version->renumberQuestions();

        $this->assertSame([3, 4, 5, 6], $this->numbersOf($group));
    }

    public function test_a_published_version_is_left_alone(): void
    {
        $group = $this->group($this->section(1), 1, [5]);
        $published = ExamVersion::query()->findOrFail($this->version->id);
        $published->state = new Published;
        $published->published_at = CarbonImmutable::now();
        $published->save();

        try {
            $published->renumberQuestions();
            $this->fail('A published version was renumbered.');
        } catch (ExamVersionAlreadyPublished) {
            $this->assertSame([5], $this->numbersOf($group));
        }
    }

    private function section(int $position): Section
    {
        return Section::factory()->create(['exam_version_id' => $this->version->id, 'position' => $position]);
    }

    /**
     * @param  list<int>  $numbers
     */
    private function group(Section $section, int $position, array $numbers): QuestionGroup
    {
        $group = QuestionGroup::factory()->create(['section_id' => $section->id, 'position' => $position]);
        foreach ($numbers as $number) {
            Question::factory()->inGroup($group)->create(['number' => $number]);
        }

        return $group;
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
