<?php

declare(strict_types=1);

namespace Tests\App\Exam;

use App\Models\User;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// SPEC US-12 AC2: the learner edits passages, groups and questions of a draft.
final class ReviseDraftTest extends TestCase
{
    use RefreshDatabase;

    private const array PASSAGE = ['title' => 'The history of glass', 'passage' => 'Revised text.'];

    private const array GROUP = [
        'questionType' => 'summary_completion',
        'instruction' => 'Complete the summary. Write ONE WORD AND/OR A NUMBER for each answer.',
        'options' => null,
    ];

    private const array QUESTION = [
        'prompt' => 'The first factory opened in ____.',
        'options' => null,
        'acceptedAnswers' => ['1850', 'eighteen-fifty'],
    ];

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function endpoints(): iterable
    {
        yield 'passage' => ['section', self::PASSAGE];
        yield 'question group' => ['group', self::GROUP];
        yield 'question' => ['question', self::QUESTION];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('endpoints')]
    public function test_guest_gets_401(string $target, array $body): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();

        $this->putJson($this->urlFor($target, $version), $body)->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('endpoints')]
    public function test_another_learner_gets_403(string $target, array $body): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->putJson($this->urlFor($target, $version), $body)
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('endpoints')]
    public function test_a_published_version_gets_409(string $target, array $body): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->putJson($this->urlFor($target, $version), $body)
            ->assertConflict()
            ->assertJsonPath('error.code', 'exam_version_already_published');
    }

    public function test_revises_a_passage(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $section = $this->sectionOf($version);

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->putJson("/api/sections/{$section->id}", self::PASSAGE)
            ->assertOk()
            ->assertJsonPath('data.id', $section->id)
            ->assertJsonPath('data.title', 'The history of glass')
            ->assertJsonPath('data.passage', 'Revised text.')
            ->assertJsonCount(2, 'data.groups');

        $this->assertSame('Revised text.', Section::query()->findOrFail($section->id)->passage);
    }

    public function test_revises_a_question_group_and_its_word_limit(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $group = $this->completionGroupOf($version);

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->putJson("/api/question-groups/{$group->id}", self::GROUP)
            ->assertOk()
            ->assertJsonPath('data.questionType', 'summary_completion')
            ->assertJsonPath('data.instruction', self::GROUP['instruction'])
            ->assertJsonPath('data.wordLimit', ['maxWords' => 1, 'allowsNumber' => true]);

        $this->assertSame(QuestionType::SummaryCompletion, QuestionGroup::query()->findOrFail($group->id)->question_type);
    }

    public function test_revises_a_question(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $question = $this->completionGroupOf($version)->questions()->firstOrFail();

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->putJson("/api/questions/{$question->id}", self::QUESTION)
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $question->id,
                'number' => $question->number,
                'prompt' => 'The first factory opened in ____.',
                'options' => null,
                'acceptedAnswers' => ['1850', 'eighteen-fifty'],
            ]]);
    }

    public function test_an_answer_over_the_word_limit_gets_422_naming_the_question(): void
    {
        // Sentence completion: "NO MORE THAN TWO WORDS".
        $version = ExamVersion::factory()->withReadingTest()->create();
        $question = $this->completionGroupOf($version)->questions()->firstOrFail();

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->putJson("/api/questions/{$question->id}", [...self::QUESTION, 'acceptedAnswers' => ['three solar panels']])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'invalid_answer_key')
            ->assertJsonPath('error.details', ['questionNumbers' => [$question->number]]);
    }

    public function test_a_shorter_word_limit_than_the_answers_gets_422_listing_them(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $group = $this->completionGroupOf($version);
        $question = $group->questions()->firstOrFail();
        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->putJson("/api/questions/{$question->id}", [...self::QUESTION, 'acceptedAnswers' => ['solar panels']])
            ->assertOk();

        $this->putJson("/api/question-groups/{$group->id}", [...self::GROUP, 'instruction' => 'Write ONE WORD ONLY.'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'invalid_answer_key')
            ->assertJsonPath('error.details.questionNumbers', [$question->number]);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, string}>
     */
    public static function invalidBodies(): iterable
    {
        yield 'passage without fields' => ['section', [], 'title'];
        yield 'passage title too long' => ['section', [...self::PASSAGE, 'title' => str_repeat('a', 256)], 'title'];
        yield 'unknown question type' => ['group', [...self::GROUP, 'questionType' => 'essay'], 'questionType'];
        yield 'blank instruction' => ['group', [...self::GROUP, 'instruction' => ''], 'instruction'];
        yield 'option without text' => ['group', [...self::GROUP, 'options' => [['label' => 'A']]], 'options.0.text'];
        yield 'answers missing' => ['question', ['prompt' => 'x', 'options' => null], 'acceptedAnswers'];
        yield 'blank answer' => ['question', [...self::QUESTION, 'acceptedAnswers' => ['']], 'acceptedAnswers.0'];
        yield 'answers not a list' => ['question', [...self::QUESTION, 'acceptedAnswers' => ['a' => 'TRUE']], 'acceptedAnswers'];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('invalidBodies')]
    public function test_an_invalid_body_gets_422(string $target, array $body, string $field): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->putJson($this->urlFor($target, $version), $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }

    private function urlFor(string $target, ExamVersion $version): string
    {
        return match ($target) {
            'section' => "/api/sections/{$this->sectionOf($version)->id}",
            'group' => "/api/question-groups/{$this->completionGroupOf($version)->id}",
            'question' => "/api/questions/{$this->completionGroupOf($version)->questions()->firstOrFail()->id}",
            default => throw new \LogicException("Unknown target {$target}."),
        };
    }

    private function sectionOf(ExamVersion $version): Section
    {
        return $version->sections()->firstOrFail();
    }

    private function completionGroupOf(ExamVersion $version): QuestionGroup
    {
        return QuestionGroup::query()
            ->whereIn('section_id', $version->sections()->select('id'))
            ->where('question_type', QuestionType::SentenceCompletion)
            ->firstOrFail();
    }

    private function ownerOf(ExamVersion $version): User
    {
        return User::query()->findOrFail($version->learner_id);
    }
}
