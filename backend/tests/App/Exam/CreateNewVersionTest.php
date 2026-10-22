<?php

declare(strict_types=1);

namespace Tests\App\Exam;

use App\Models\User;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\States\Published;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-12 AC6: editing a published exam starts a new draft version.
final class CreateNewVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();

        $this->postJson("/api/exam-versions/{$version->id}/new-version")->assertUnauthorized();
    }

    public function test_creates_the_next_draft_with_the_same_content(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();

        $response = $this->actingAs($this->ownerOf($published), 'sanctum')
            ->postJson("/api/exam-versions/{$published->id}/new-version")
            ->assertCreated()
            ->assertJsonPath('data.examId', $published->exam_id)
            ->assertJsonPath('data.number', 2)
            ->assertJsonPath('data.state', 'draft')
            ->assertJsonPath('data.publishedAt', null)
            ->assertJsonCount(3, 'data.sections');

        $this->assertNotSame($published->id, $response->json('data.id'));
        $this->assertInstanceOf(Published::class, ExamVersion::query()->findOrFail($published->id)->state);
    }

    public function test_returns_the_existing_draft_with_200(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();
        $owner = $this->ownerOf($published);
        $draftId = $this->actingAs($owner, 'sanctum')
            ->postJson("/api/exam-versions/{$published->id}/new-version")
            ->assertCreated()
            ->json('data.id');

        $this->postJson("/api/exam-versions/{$published->id}/new-version")
            ->assertOk()
            ->assertJsonPath('data.id', $draftId);

        $this->assertSame(2, ExamVersion::query()->where('exam_id', $published->exam_id)->count());
    }

    public function test_a_draft_cannot_be_the_starting_point(): void
    {
        $draft = ExamVersion::factory()->withReadingTest()->create();

        $this->actingAs($this->ownerOf($draft), 'sanctum')
            ->postJson("/api/exam-versions/{$draft->id}/new-version")
            ->assertConflict()
            ->assertExactJson(['error' => [
                'code' => 'exam_version_not_published',
                'message' => "Exam version [{$draft->id}] is not published.",
                'details' => [],
            ]]);
    }

    public function test_another_learner_gets_403(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson("/api/exam-versions/{$published->id}/new-version")
            ->assertForbidden();

        $this->assertSame(1, ExamVersion::query()->where('exam_id', $published->exam_id)->count());
    }

    private function ownerOf(ExamVersion $version): User
    {
        return User::query()->findOrFail($version->learner_id);
    }
}
