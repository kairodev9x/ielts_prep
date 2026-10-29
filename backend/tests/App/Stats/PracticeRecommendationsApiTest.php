<?php

declare(strict_types=1);

namespace Tests\App\Stats;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\Section;
use Domain\LearnerProfile\Models\QuestionOutcome;
use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-51 AC1–AC4.
final class PracticeRecommendationsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/recommendations')->assertUnauthorized();
    }

    public function test_empty_without_a_weakness(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->getJson('/api/recommendations')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_recommends_the_passage_with_the_weak_type(): void
    {
        CarbonImmutable::setTestNow('2026-10-27 12:00:00');
        $version = ExamVersion::factory()->withReadingTest()->published()->create();
        $version->load('exam');
        $second = Section::query()->where('exam_version_id', $version->id)->where('position', 2)->firstOrFail();
        $learner = $this->ownerOf($version);
        QuestionTypeMastery::factory()->create([
            'learner_id' => $learner->id,
            'question_type' => QuestionType::MatchingHeadings,
            'mastery' => 0.35,
            'sample_size' => 20,
        ]);
        // Passage 2 opens with 6 matching headings questions (14–19).
        QuestionOutcome::factory()->create([
            'learner_id' => $learner->id,
            'question_id' => Question::query()->inVersion($version->id)->where('number', 14)->firstOrFail()->id,
            'question_type' => QuestionType::MatchingHeadings,
            'occurred_at' => CarbonImmutable::parse('2026-10-01 08:30:00'),
        ]);

        $this->actingAs($learner, 'sanctum')
            ->getJson('/api/recommendations')
            ->assertOk()
            ->assertExactJson(['data' => [[
                'questionType' => 'matching_headings',
                'mastery' => 0.35,
                'sampleSize' => 20,
                'passages' => [[
                    'examId' => $version->exam_id,
                    'examTitle' => $version->exam->title,
                    'examVersionId' => $version->id,
                    'sectionId' => $second->id,
                    'position' => 2,
                    'title' => $second->title,
                    'questionCount' => 6,
                    'lastPractisedAt' => '2026-10-01T08:30:00+00:00',
                ]],
            ]]]);
    }

    public function test_a_weakness_without_a_passage_lists_no_passages(): void
    {
        $learner = User::factory()->create();
        QuestionTypeMastery::factory()->create([
            'learner_id' => $learner->id,
            'question_type' => QuestionType::TrueFalseNotGiven,
            'mastery' => 0.4,
            'sample_size' => 12,
        ]);
        ExamVersion::factory()->withReadingTest()->published()->create();

        $this->actingAs($learner, 'sanctum')
            ->getJson('/api/recommendations')
            ->assertOk()
            ->assertJsonPath('data.0.questionType', 'true_false_not_given')
            ->assertJsonPath('data.0.passages', []);
    }

    private function ownerOf(ExamVersion $version): User
    {
        return User::query()->findOrFail($version->learner_id);
    }
}
