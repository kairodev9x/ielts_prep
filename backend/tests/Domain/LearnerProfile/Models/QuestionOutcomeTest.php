<?php

declare(strict_types=1);

namespace Tests\Domain\LearnerProfile\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\LearnerProfile\Models\LearnerProfile;
use Domain\LearnerProfile\Models\QuestionOutcome;
use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Domain\LearnerProfile\ValueObjects\Mastery;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class QuestionOutcomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_latest_of_type_is_the_learners_type_newest_first(): void
    {
        $learner = User::factory()->create();
        $older = $this->outcome($learner, QuestionType::MatchingHeadings, '2026-10-20 09:00:00');
        $newerFirst = $this->outcome($learner, QuestionType::MatchingHeadings, '2026-10-22 09:00:00');
        $newerSecond = $this->outcome($learner, QuestionType::MatchingHeadings, '2026-10-22 09:00:00');
        $this->outcome($learner, QuestionType::ShortAnswer, '2026-10-22 09:00:00');
        $this->outcome(User::factory()->create(), QuestionType::MatchingHeadings, '2026-10-22 09:00:00');

        $ids = QuestionOutcome::query()->latestOfType($learner->id, QuestionType::MatchingHeadings)->pluck('id')->all();

        $this->assertSame([$newerSecond->id, $newerFirst->id, $older->id], $ids);
    }

    public function test_an_attempt_question_is_recorded_once(): void
    {
        $outcome = QuestionOutcome::factory()->create(['attempt_id' => 3, 'question_id' => 9]);

        $this->expectException(UniqueConstraintViolationException::class);

        QuestionOutcome::factory()->create(['learner_id' => $outcome->learner_id, 'attempt_id' => 3, 'question_id' => 9]);
    }

    public function test_one_mastery_per_learner_and_type(): void
    {
        $profile = LearnerProfile::factory()->create();
        QuestionTypeMastery::factory()->create(['learner_id' => $profile->learner_id, 'mastery' => 0.45, 'sample_size' => 20]);

        $stored = $profile->questionTypeMasteries()->sole();
        $this->assertEquals(new Mastery(0.45, 20), $stored->toMastery());

        $this->expectException(UniqueConstraintViolationException::class);
        QuestionTypeMastery::factory()->create(['learner_id' => $profile->learner_id]);
    }

    private function outcome(User $learner, QuestionType $type, string $at): QuestionOutcome
    {
        return QuestionOutcome::factory()->create([
            'learner_id' => $learner->id,
            'question_type' => $type,
            'occurred_at' => CarbonImmutable::parse($at),
        ]);
    }
}
