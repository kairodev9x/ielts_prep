<?php

declare(strict_types=1);

namespace Tests\App\Stats;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Domain\Practice\Models\Attempt;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\ValueObjects\Band;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-50 AC1–AC4.
final class StatsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/stats/mastery')->assertUnauthorized();
        $this->getJson('/api/stats/reading-bands')->assertUnauthorized();
    }

    public function test_lists_every_question_type_with_its_mastery_and_the_weaknesses_weakest_first(): void
    {
        $learner = User::factory()->create();
        $this->mastery($learner, QuestionType::MatchingHeadings, 0.45, 20);
        $this->mastery($learner, QuestionType::ShortAnswer, 0.3, 10);
        $this->mastery($learner, QuestionType::TrueFalseNotGiven, 0.9, 20);
        $this->mastery($learner, QuestionType::SentenceCompletion, 0.2, 5);
        $this->mastery(User::factory()->create(), QuestionType::YesNoNotGiven, 0.1, 20);

        $response = $this->actingAs($learner, 'sanctum')
            ->getJson('/api/stats/mastery')
            ->assertOk()
            ->assertJsonCount(count(QuestionType::cases()), 'data.questionTypes')
            ->assertJsonPath('data.window', 20)
            ->assertJsonPath('data.minSampleSize', 8)
            ->assertJsonPath('data.weaknessBelow', 0.6)
            ->assertJsonPath('data.weaknesses.0.questionType', 'short_answer')
            ->assertJsonPath('data.weaknesses.1.questionType', 'matching_headings')
            ->assertJsonCount(2, 'data.weaknesses');

        $byType = $response->collect('data.questionTypes')->keyBy('questionType');
        $this->assertSame(
            ['questionType' => 'sentence_completion', 'mastery' => 0.2, 'sampleSize' => 5, 'hasEnoughData' => false, 'isWeakness' => false],
            $byType['sentence_completion'],
        );
        $this->assertSame(
            ['questionType' => 'yes_no_not_given', 'mastery' => null, 'sampleSize' => 0, 'hasEnoughData' => false, 'isWeakness' => false],
            $byType['yes_no_not_given'],
        );
        $this->assertSame(
            ['questionType' => 'true_false_not_given', 'mastery' => 0.9, 'sampleSize' => 20, 'hasEnoughData' => true, 'isWeakness' => false],
            $byType['true_false_not_given'],
        );
    }

    public function test_reading_bands_are_the_learners_scored_tests_oldest_first(): void
    {
        $learner = User::factory()->create();
        $later = $this->scoredTest($learner, '2026-10-21 10:00:00', 7.0, 30);
        $earlier = $this->scoredTest($learner, '2026-10-20 10:00:00', 6.0, 23);
        Attempt::factory()->practice(5)->scored(band: null)->create(['learner_id' => $learner->id]);
        Attempt::factory()->create(['learner_id' => $learner->id]);
        $this->scoredTest(User::factory()->create(), '2026-10-20 10:00:00', 9.0, 40);

        $this->actingAs($learner, 'sanctum')
            ->getJson('/api/stats/reading-bands')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.attemptId', $earlier->id)
            ->assertJsonPath('data.0.band', 6)
            ->assertJsonPath('data.0.rawScore', 23)
            ->assertJsonPath('data.0.scoredAt', '2026-10-20T10:00:00+00:00')
            ->assertJsonPath('data.1.attemptId', $later->id)
            ->assertJsonPath('data.1.band', 7);
    }

    private function mastery(User $learner, QuestionType $type, float $mastery, int $sampleSize): void
    {
        QuestionTypeMastery::factory()->create([
            'learner_id' => $learner->id,
            'question_type' => $type,
            'mastery' => $mastery,
            'sample_size' => $sampleSize,
        ]);
    }

    private function scoredTest(User $learner, string $scoredAt, float $band, int $rawScore): Attempt
    {
        return Attempt::factory()->scored(rawScore: $rawScore, band: new Band($band))->create([
            'learner_id' => $learner->id,
            'scored_at' => CarbonImmutable::parse($scoredAt),
        ]);
    }
}
