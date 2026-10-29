<?php

declare(strict_types=1);

namespace Tests\App\Exam;

use App\Models\User;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\Domain\Exam\Concerns\WritesBlankDrafts;
use Tests\TestCase;

// SPEC US-12 AC7: adding and removing groups and questions in a draft.
final class DraftStructureTest extends TestCase
{
    use RefreshDatabase;
    use WritesBlankDrafts;

    private const array NEW_GROUP = [
        'questionType' => 'sentence_completion',
        'instruction' => 'Complete the sentences. Write NO MORE THAN TWO WORDS.',
        'questionCount' => 2,
    ];

    public function test_guest_gets_401(): void
    {
        $draft = $this->blankDraft();
        $group = $this->addGroup($draft, 1, 1);
        $question = Question::query()->where('question_group_id', $group->id)->sole();

        $this->postJson("/api/sections/{$group->section_id}/question-groups", self::NEW_GROUP)->assertUnauthorized();
        $this->postJson("/api/question-groups/{$group->id}/questions")->assertUnauthorized();
        $this->deleteJson("/api/questions/{$question->id}")->assertUnauthorized();
        $this->deleteJson("/api/question-groups/{$group->id}")->assertUnauthorized();
    }

    public function test_adding_a_group_answers_201_with_the_renumbered_draft(): void
    {
        $draft = $this->blankDraft();
        $this->addGroup($draft, 2, 3);
        $first = $this->passageOf($draft, 1);

        $this->as($draft)
            ->postJson("/api/sections/{$first->id}/question-groups", self::NEW_GROUP)
            ->assertCreated()
            ->assertJsonPath('data.id', $draft->id)
            ->assertJsonPath('data.sections.0.groups.0.questionType', 'sentence_completion')
            ->assertJsonPath('data.sections.0.groups.0.instruction', self::NEW_GROUP['instruction'])
            ->assertJsonPath('data.sections.0.groups.0.wordLimit', ['maxWords' => 2, 'allowsNumber' => false])
            ->assertJsonPath('data.sections.0.groups.0.questions.0.number', 1)
            ->assertJsonPath('data.sections.0.groups.0.questions.0.prompt', null)
            ->assertJsonPath('data.sections.0.groups.0.questions.0.acceptedAnswers', [])
            ->assertJsonPath('data.sections.0.groups.0.questions.1.number', 2)
            ->assertJsonPath('data.sections.1.groups.0.questions.0.number', 3);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidGroup(): array
    {
        return [
            'no type' => [['questionType' => null], 'questionType'],
            'unknown type' => [['questionType' => 'essay'], 'questionType'],
            'blank instruction' => [['instruction' => ' '], 'instruction'],
            'no questions' => [['questionCount' => 0], 'questionCount'],
            'more than a test' => [['questionCount' => 41], 'questionCount'],
            'not a number' => [['questionCount' => 'two'], 'questionCount'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidGroup')]
    public function test_an_invalid_group_is_422(array $override, string $field): void
    {
        $draft = $this->blankDraft();

        $this->as($draft)
            ->postJson("/api/sections/{$this->passageOf($draft, 1)->id}/question-groups", [...self::NEW_GROUP, ...$override])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame(0, QuestionGroup::query()->count());
    }

    public function test_going_past_forty_questions_is_422_with_the_numbers(): void
    {
        $draft = $this->blankDraft();
        $this->addGroup($draft, 1, 39);

        $this->as($draft)
            ->postJson("/api/sections/{$this->passageOf($draft, 2)->id}/question-groups", self::NEW_GROUP)
            ->assertUnprocessable()
            ->assertExactJson(['error' => [
                'code' => 'too_many_questions',
                'message' => 'Cannot add 2 question(s): the draft has 39 of at most 40.',
                'details' => ['questionCount' => 39, 'adding' => 2, 'maximum' => 40],
            ]]);
    }

    public function test_adding_a_question_answers_201_with_the_renumbered_draft(): void
    {
        $draft = $this->blankDraft();
        $group = $this->addGroup($draft, 1, 1);
        $this->addGroup($draft, 1, 1);

        $this->as($draft)
            ->postJson("/api/question-groups/{$group->id}/questions")
            ->assertCreated()
            ->assertJsonCount(2, 'data.sections.0.groups.0.questions')
            ->assertJsonPath('data.sections.0.groups.0.questions.1.number', 2)
            ->assertJsonPath('data.sections.0.groups.1.questions.0.number', 3);
    }

    public function test_removing_a_question_answers_with_the_renumbered_draft(): void
    {
        $draft = $this->blankDraft();
        $group = $this->addGroup($draft, 1, 3);
        $second = Question::query()->where('question_group_id', $group->id)->where('number', 2)->sole();

        $this->as($draft)
            ->deleteJson("/api/questions/{$second->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.sections.0.groups.0.questions')
            ->assertJsonPath('data.sections.0.groups.0.questions.1.number', 2);

        $this->assertNull(Question::query()->find($second->id));
    }

    public function test_removing_a_group_answers_with_the_renumbered_draft(): void
    {
        $draft = $this->blankDraft();
        $removed = $this->addGroup($draft, 1, 3);
        $this->addGroup($draft, 1, 1);

        $this->as($draft)
            ->deleteJson("/api/question-groups/{$removed->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.sections.0.groups')
            ->assertJsonPath('data.sections.0.groups.0.position', 1)
            ->assertJsonPath('data.sections.0.groups.0.questions.0.number', 1);
    }

    public function test_another_learners_draft_is_404(): void
    {
        $draft = $this->blankDraft();
        $group = $this->addGroup($draft, 1, 1);
        $question = Question::query()->where('question_group_id', $group->id)->sole();
        $other = $this->actingAs(User::factory()->create(), 'sanctum');

        $other->postJson("/api/sections/{$group->section_id}/question-groups", self::NEW_GROUP)->assertNotFound();
        $other->postJson("/api/question-groups/{$group->id}/questions")->assertNotFound();
        $other->deleteJson("/api/questions/{$question->id}")->assertNotFound();
        $other->deleteJson("/api/question-groups/{$group->id}")->assertNotFound();

        $this->assertSame(1, Question::query()->count());
    }

    public function test_a_published_version_is_409(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();
        $section = Section::query()->where('exam_version_id', $published->id)->where('position', 1)->firstOrFail();
        $group = QuestionGroup::query()->where('section_id', $section->id)->where('position', 1)->firstOrFail();
        $question = Question::query()->where('question_group_id', $group->id)->orderBy('number')->firstOrFail();
        $owner = $this->as($published);

        $this->assertConflict($owner->postJson("/api/sections/{$section->id}/question-groups", self::NEW_GROUP));
        $this->assertConflict($owner->postJson("/api/question-groups/{$group->id}/questions"));
        $this->assertConflict($owner->deleteJson("/api/questions/{$question->id}"));
        $this->assertConflict($owner->deleteJson("/api/question-groups/{$group->id}"));

        $this->assertSame(40, Question::query()->inVersion($published->id)->count());
    }

    private function as(ExamVersion $version): self
    {
        return $this->actingAs(User::query()->findOrFail($version->learner_id), 'sanctum');
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    private function assertConflict(TestResponse $response): void
    {
        $response->assertConflict()->assertJsonPath('error.code', 'exam_version_already_published');
    }
}
