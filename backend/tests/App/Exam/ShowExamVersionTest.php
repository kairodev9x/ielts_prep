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
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

// SPEC US-12: the review screen loads the whole version, answers included.
final class ShowExamVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $version = ExamVersion::factory()->create();

        $this->getJson("/api/exam-versions/{$version->id}")->assertUnauthorized();
    }

    public function test_another_learner_gets_403(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson("/api/exam-versions/{$version->id}")
            ->assertForbidden();
    }

    public function test_an_unknown_version_is_404(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/exam-versions/999')
            ->assertNotFound();
    }

    public function test_returns_the_version_with_its_exam(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->getJson("/api/exam-versions/{$version->id}")
            ->assertOk()
            ->assertJson(fn (AssertableJson $json) => $json->has('data', fn (AssertableJson $data) => $data
                ->where('id', $version->id)
                ->where('examId', $version->exam_id)
                ->where('number', 1)
                ->where('state', 'draft')
                ->where('publishedAt', null)
                ->where('title', $version->exam->title)
                ->where('module', 'academic')
                ->where('skill', 'reading')
                ->has('sections', 3)));
    }

    public function test_returns_sections_groups_and_questions_with_answers(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $section = $version->sections()->firstOrFail();
        $completion = QuestionGroup::query()->where('section_id', $section->id)->where('question_type', QuestionType::SentenceCompletion)->firstOrFail();
        $question = $completion->questions()->firstOrFail();

        $response = $this->actingAs($this->ownerOf($version), 'sanctum')
            ->getJson("/api/exam-versions/{$version->id}")
            ->assertOk();

        $response
            ->assertJsonPath('data.sections.0.id', $section->id)
            ->assertJsonPath('data.sections.0.position', 1)
            ->assertJsonPath('data.sections.0.passage', $section->passage)
            ->assertJsonPath('data.sections.0.groups.1.id', $completion->id)
            ->assertJsonPath('data.sections.0.groups.1.questionType', 'sentence_completion')
            ->assertJsonPath('data.sections.0.groups.1.instruction', $completion->instruction)
            ->assertJsonPath('data.sections.0.groups.1.options', null)
            ->assertJsonPath('data.sections.0.groups.1.wordLimit', ['maxWords' => 2, 'allowsNumber' => false])
            ->assertJsonPath('data.sections.0.groups.1.questions.0', [
                'id' => $question->id,
                'number' => $question->number,
                'prompt' => $question->prompt,
                'options' => null,
                'acceptedAnswers' => $question->answer_key->accepted ?? [],
            ])
            ->assertJsonPath('data.sections.0.groups.0.wordLimit', null);
    }

    public function test_options_keep_label_then_text(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();

        $response = $this->actingAs($this->ownerOf($version), 'sanctum')
            ->getJson("/api/exam-versions/{$version->id}")
            ->assertOk();

        // Passage 2, group 1: matching headings with a shared list.
        $options = $response->json('data.sections.1.groups.0.options');
        $this->assertIsArray($options);
        $this->assertSame(['label', 'text'], array_keys($options[0]));
        $this->assertSame('i', $options[0]['label']);
    }

    public function test_a_question_without_an_answer_has_no_accepted_answers(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        Question::query()->inVersion($version->id)->where('number', 1)->update(['answer_key' => null]);

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->getJson("/api/exam-versions/{$version->id}")
            ->assertOk()
            ->assertJsonPath('data.sections.0.groups.0.questions.0.acceptedAnswers', []);
    }

    public function test_a_published_version_shows_its_state_and_date(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();

        $response = $this->actingAs($this->ownerOf($version), 'sanctum')
            ->getJson("/api/exam-versions/{$version->id}")
            ->assertOk()
            ->assertJsonPath('data.state', 'published');

        $this->assertSame($version->published_at?->toIso8601String(), $response->json('data.publishedAt'));
    }

    private function ownerOf(ExamVersion|Section $record): User
    {
        return User::query()->findOrFail($record->learner_id);
    }
}
