<?php

declare(strict_types=1);

namespace Tests\App\Exam;

use App\Models\User;
use Domain\Exam\Models\Exam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-21.
final class RenameExamTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $exam = Exam::factory()->create();

        $this->putJson("/api/exams/{$exam->id}", ['title' => 'New'])->assertUnauthorized();
    }

    public function test_renames_the_exam_shown_in_the_library(): void
    {
        $exam = Exam::factory()->create(['title' => 'Old']);
        $learner = User::query()->findOrFail($exam->learner_id);

        $this->actingAs($learner, 'sanctum')
            ->putJson("/api/exams/{$exam->id}", ['title' => 'Cambridge 18 – Test 2'])
            ->assertNoContent();

        $this->getJson('/api/exams')->assertJsonPath('data.0.title', 'Cambridge 18 – Test 2');
    }

    public function test_another_learners_exam_answers_404(): void
    {
        $exam = Exam::factory()->create(['title' => 'Old']);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->putJson("/api/exams/{$exam->id}", ['title' => 'Mine now'])
            ->assertNotFound();

        $this->assertSame('Old', $exam->refresh()->title);
    }

    public function test_title_is_required_and_limited(): void
    {
        $exam = Exam::factory()->create();
        $learner = User::query()->findOrFail($exam->learner_id);

        $this->actingAs($learner, 'sanctum')
            ->putJson("/api/exams/{$exam->id}", ['title' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        $this->actingAs($learner, 'sanctum')
            ->putJson("/api/exams/{$exam->id}", ['title' => str_repeat('a', 256)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }
}
