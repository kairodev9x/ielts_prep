<?php

declare(strict_types=1);

namespace Tests\App\Exam;

use App\Models\User;
use Domain\Exam\Events\ExamPublished;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\States\Draft;
use Domain\Exam\States\Published;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

// SPEC US-12 AC5–AC6.
final class PublishExamVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();

        $this->postJson("/api/exam-versions/{$version->id}/publish")->assertUnauthorized();
    }

    public function test_publishes_a_complete_draft(): void
    {
        Event::fake([ExamPublished::class]);
        $version = ExamVersion::factory()->withReadingTest()->create();

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->postJson("/api/exam-versions/{$version->id}/publish")
            ->assertOk()
            ->assertJsonPath('data.id', $version->id)
            ->assertJsonPath('data.state', 'published');

        $this->assertInstanceOf(Published::class, ExamVersion::query()->findOrFail($version->id)->state);
        Event::assertDispatched(ExamPublished::class);
    }

    public function test_an_incomplete_draft_gets_422_with_every_problem(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        Question::query()->inVersion($version->id)->where('number', 40)->delete();
        Question::query()->inVersion($version->id)->whereIn('number', [7, 2])->update(['answer_key' => null]);

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->postJson("/api/exam-versions/{$version->id}/publish")
            ->assertUnprocessable()
            ->assertExactJson(['error' => [
                'code' => 'exam_version_not_publishable',
                'message' => 'Exam version cannot be published: it has 39 questions instead of 40; questions 2, 7 have no answer.',
                'details' => [
                    'questionCount' => 39,
                    'requiredQuestionCount' => 40,
                    'questionsWithoutAnswer' => [2, 7],
                    'emptyPassages' => [],
                    'emptyGroups' => [],
                ],
            ]]);

        $this->assertInstanceOf(Draft::class, ExamVersion::query()->findOrFail($version->id)->state);
    }

    public function test_a_published_version_gets_409(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->postJson("/api/exam-versions/{$version->id}/publish")
            ->assertConflict()
            ->assertExactJson(['error' => [
                'code' => 'exam_version_already_published',
                'message' => "Exam version [{$version->id}] is already published.",
                'details' => [],
            ]]);
    }

    public function test_another_learner_gets_404(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson("/api/exam-versions/{$version->id}/publish")
            ->assertNotFound();

        $this->assertInstanceOf(Draft::class, ExamVersion::query()->findOrFail($version->id)->state);
    }

    private function ownerOf(ExamVersion $version): User
    {
        return User::query()->findOrFail($version->learner_id);
    }
}
