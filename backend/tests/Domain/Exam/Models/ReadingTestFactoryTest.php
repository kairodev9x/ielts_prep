<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Models;

use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Exam\States\Draft;
use Domain\Exam\States\Published;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\Enums\Skill;
use Domain\Shared\ValueObjects\WordLimit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

final class ReadingTestFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_builds_three_passages_with_forty_questions_numbered_in_order(): void
    {
        $version = $this->createReadingTest();

        $this->assertSame([1, 2, 3], $version->sections->pluck('position')->all());
        $this->assertSame(range(1, 40), $this->questionsOf($version)->pluck('number')->all());
        $this->assertSame(
            [13, 13, 14],
            $version->sections->map(fn (Section $section): int => $section->groups->sum(
                fn (QuestionGroup $group): int => $group->questions->count(),
            ))->all(),
        );
    }

    public function test_every_question_has_an_answer_that_fits_its_type_and_word_limit(): void
    {
        $version = $this->createReadingTest();

        foreach ($this->groupsOf($version) as $group) {
            foreach ($group->questions as $question) {
                $accepted = $question->answer_key->accepted ?? [];
                $this->assertCount(1, $accepted, "Question {$question->number}");
                $this->assertEquals(
                    WordLimit::fromInstruction($group->instruction),
                    $question->answer_key?->wordLimit,
                    "Question {$question->number}",
                );

                $choices = $question->options ?? $group->options;
                $expected = match (true) {
                    $choices !== null => array_column($choices, 'label'),
                    $group->question_type === QuestionType::TrueFalseNotGiven => ['TRUE', 'FALSE', 'NOT GIVEN'],
                    $group->question_type === QuestionType::YesNoNotGiven => ['YES', 'NO', 'NOT GIVEN'],
                    default => null,
                };

                if ($expected !== null) {
                    $this->assertContains($accepted[0], $expected, "Question {$question->number}");
                }
            }
        }
    }

    public function test_multiple_choice_questions_carry_their_own_options(): void
    {
        $version = $this->createReadingTest();

        $multipleChoice = collect($this->groupsOf($version))
            ->firstOrFail(fn (QuestionGroup $group): bool => $group->question_type === QuestionType::MultipleChoice);

        $this->assertNull($multipleChoice->options);
        foreach ($multipleChoice->questions as $question) {
            $this->assertSame(['A', 'B', 'C', 'D'], array_column($question->options ?? [], 'label'));
        }
    }

    public function test_every_record_belongs_to_the_learner_of_the_exam(): void
    {
        $version = $this->createReadingTest();
        $learnerId = $version->exam->learner_id;

        $this->assertSame($learnerId, $version->learner_id);
        foreach ($version->sections as $section) {
            $this->assertSame($learnerId, $section->learner_id);
            foreach ($section->groups as $group) {
                $this->assertSame($learnerId, $group->learner_id);
            }
        }
        $this->assertSame([$learnerId], $this->questionsOf($version)->pluck('learner_id')->unique()->values()->all());
    }

    public function test_a_question_made_on_its_own_creates_its_parents_for_one_learner(): void
    {
        $question = Question::factory()->create();

        $group = $question->group;
        $version = $group->section->version;

        $this->assertSame($question->learner_id, $group->learner_id);
        $this->assertSame($question->learner_id, $group->section->learner_id);
        $this->assertSame($question->learner_id, $version->learner_id);
        $this->assertSame($question->learner_id, $version->exam->learner_id);
    }

    public function test_defaults_to_an_academic_reading_draft(): void
    {
        $version = ExamVersion::factory()->create()->refresh();

        $this->assertInstanceOf(Draft::class, $version->state);
        $this->assertNull($version->published_at);
        $this->assertSame(Module::Academic, $version->exam->module);
        $this->assertSame(Skill::Reading, $version->exam->skill);
    }

    public function test_published_state_sets_the_publish_time(): void
    {
        $version = ExamVersion::factory()->published()->create()->refresh();

        $this->assertInstanceOf(Published::class, $version->state);
        $this->assertNotNull($version->published_at);
    }

    private function createReadingTest(): ExamVersion
    {
        return ExamVersion::factory()
            ->withReadingTest()
            ->create()
            ->load('sections.groups.questions');
    }

    /**
     * @return Collection<int, Question>
     */
    private function questionsOf(ExamVersion $version): Collection
    {
        $questions = [];
        foreach ($this->groupsOf($version) as $group) {
            array_push($questions, ...$group->questions->all());
        }

        return new Collection($questions);
    }

    /**
     * @return list<QuestionGroup>
     */
    private function groupsOf(ExamVersion $version): array
    {
        $groups = [];
        foreach ($version->sections as $section) {
            array_push($groups, ...$section->groups->all());
        }

        return $groups;
    }
}
