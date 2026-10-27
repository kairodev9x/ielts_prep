<?php

declare(strict_types=1);

namespace Tests\App\Practice;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\Section;
use Domain\Practice\Models\Attempt;
use Domain\Practice\Models\AttemptAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-60 AC1.
final class AttemptsInProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/attempts/in-progress')->assertUnauthorized();
    }

    public function test_lists_the_learners_unfinished_attempts_newest_first(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-27 09:00:00'));
        $version = ExamVersion::factory()->withReadingTest()->published()->create();
        $learner = User::query()->findOrFail($version->learner_id);
        $section = Section::query()->where('exam_version_id', $version->id)->where('position', 2)->firstOrFail();

        $practice = Attempt::factory()->forVersion($version)->practice($section->id)->create(['started_at' => CarbonImmutable::parse('2026-10-26 09:00:00')]);
        $test = Attempt::factory()->forVersion($version)->create([
            'started_at' => CarbonImmutable::parse('2026-10-27 08:50:00'),
            'deadline' => CarbonImmutable::parse('2026-10-27 09:50:00'),
        ]);
        $question = Question::query()->inVersion($version->id)->where('number', 1)->firstOrFail();
        AttemptAnswer::factory()->for($test)->create(['learner_id' => $learner->id, 'question_id' => $question->id, 'answer' => 'TRUE']);

        // Not listed: scored, out of time, someone else's.
        Attempt::factory()->forVersion($version)->scored()->create();
        Attempt::factory()->forVersion($version)->create(['deadline' => CarbonImmutable::parse('2026-10-27 08:00:00')]);
        Attempt::factory()->create();

        $this->actingAs($learner, 'sanctum')
            ->getJson('/api/attempts/in-progress')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $test->id)
            ->assertJsonPath('data.0.mode', 'test')
            ->assertJsonPath('data.0.sectionPosition', null)
            ->assertJsonPath('data.0.answeredCount', 1)
            ->assertJsonPath('data.0.questionCount', 40)
            ->assertJsonPath('data.0.deadline', '2026-10-27T09:50:00+00:00')
            ->assertJsonPath('data.1.id', $practice->id)
            ->assertJsonPath('data.1.sectionPosition', 2)
            ->assertJsonPath('data.1.questionCount', 13);
    }
}
