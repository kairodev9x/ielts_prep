<?php

declare(strict_types=1);

namespace Tests\App\Exam;

use App\Models\User;
use Domain\Exam\Models\Exam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-22 AC1–AC2.
final class ArchiveExamTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $exam = Exam::factory()->create();

        $this->postJson("/api/exams/{$exam->id}/archive")->assertUnauthorized();
        $this->postJson("/api/exams/{$exam->id}/restore")->assertUnauthorized();
    }

    public function test_archived_exam_moves_to_the_archived_list_and_back(): void
    {
        $learner = User::factory()->create();
        $kept = Exam::factory()->create(['learner_id' => $learner->id]);
        $hidden = Exam::factory()->create(['learner_id' => $learner->id]);
        $this->actingAs($learner, 'sanctum');

        $this->postJson("/api/exams/{$hidden->id}/archive")->assertNoContent();

        $this->getJson('/api/exams')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $kept->id);
        $this->getJson('/api/exams?archived=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $hidden->id);

        $this->postJson("/api/exams/{$hidden->id}/restore")->assertNoContent();

        $this->getJson('/api/exams')->assertJsonCount(2, 'data');
        $this->getJson('/api/exams?archived=1')->assertJsonCount(0, 'data');
    }

    public function test_another_learners_exam_answers_404(): void
    {
        $exam = Exam::factory()->create();
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson("/api/exams/{$exam->id}/archive")->assertNotFound();
        $this->postJson("/api/exams/{$exam->id}/restore")->assertNotFound();
        $this->assertNull($exam->refresh()->archived_at);
    }

    public function test_archived_filter_must_be_a_boolean(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/exams?archived=maybe')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['archived']);
    }
}
