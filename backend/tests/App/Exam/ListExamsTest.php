<?php

declare(strict_types=1);

namespace Tests\App\Exam;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-20 AC1: the library lists only the learner's own exams.
final class ListExamsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/exams')->assertUnauthorized();
    }

    public function test_lists_the_learners_exams_newest_first(): void
    {
        $learner = User::factory()->create();
        // Created in reverse order so that sorting by id alone would fail.
        CarbonImmutable::setTestNow('2026-10-21 09:00:00');
        $newer = Exam::factory()->generalTraining()->create(['learner_id' => $learner->id, 'title' => 'Cambridge 18 – Test 2 – Reading']);
        CarbonImmutable::setTestNow('2026-10-20 09:00:00');
        $older = Exam::factory()->create(['learner_id' => $learner->id, 'title' => 'Cambridge 17 – Test 1 – Reading']);
        Exam::factory()->create();

        $this->actingAs($learner, 'sanctum')
            ->getJson('/api/exams')
            ->assertOk()
            ->assertExactJson(['data' => [
                [
                    'id' => $newer->id,
                    'title' => 'Cambridge 18 – Test 2 – Reading',
                    'module' => 'general_training',
                    'skill' => 'reading',
                    'publishedVersionId' => null,
                    'draftVersionId' => null,
                ],
                [
                    'id' => $older->id,
                    'title' => 'Cambridge 17 – Test 1 – Reading',
                    'module' => 'academic',
                    'skill' => 'reading',
                    'publishedVersionId' => null,
                    'draftVersionId' => null,
                ],
            ]]);
    }

    public function test_points_to_the_latest_published_version_and_the_draft(): void
    {
        $exam = Exam::factory()->create();
        ExamVersion::factory()->for($exam)->published()->create(['number' => 1]);
        $latestPublished = ExamVersion::factory()->for($exam)->published()->create(['number' => 2]);
        $draft = ExamVersion::factory()->for($exam)->create(['number' => 3]);

        $this->actingAs(User::query()->findOrFail($exam->learner_id), 'sanctum')
            ->getJson('/api/exams')
            ->assertOk()
            ->assertJsonPath('data.0.publishedVersionId', $latestPublished->id)
            ->assertJsonPath('data.0.draftVersionId', $draft->id);
    }

    public function test_a_learner_without_exams_gets_an_empty_list(): void
    {
        Exam::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/exams')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }
}
