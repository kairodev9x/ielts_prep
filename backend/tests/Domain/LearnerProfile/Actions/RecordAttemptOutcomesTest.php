<?php

declare(strict_types=1);

namespace Tests\Domain\LearnerProfile\Actions;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\LearnerProfile\Actions\RecordAttemptOutcomes;
use Domain\LearnerProfile\Data\RecordAttemptOutcomesData;
use Domain\LearnerProfile\Events\QuestionTypeMasteryUpdated;
use Domain\LearnerProfile\Events\WeaknessIdentified;
use Domain\LearnerProfile\Models\LearnerProfile;
use Domain\LearnerProfile\Models\QuestionOutcome;
use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Domain\Practice\Events\Data\QuestionResult;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

// ADR-0011.
final class RecordAttemptOutcomesTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;

    private int $nextQuestionId = 1;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([QuestionTypeMasteryUpdated::class, WeaknessIdentified::class]);
        $this->learner = User::factory()->create();
    }

    public function test_records_each_question_and_the_mastery_of_each_type(): void
    {
        $this->record(attemptId: 1, results: [
            ...$this->results(QuestionType::TrueFalseNotGiven, right: 3, wrong: 1),
            ...$this->results(QuestionType::MatchingHeadings, right: 1, wrong: 1),
        ]);

        $this->assertTrue(LearnerProfile::query()->where('learner_id', $this->learner->id)->exists());
        $this->assertSame(6, QuestionOutcome::query()->ownedBy($this->learner->id)->count());
        $this->assertMastery(QuestionType::TrueFalseNotGiven, 0.75, 4);
        $this->assertMastery(QuestionType::MatchingHeadings, 0.5, 2);
        Event::assertDispatched(
            QuestionTypeMasteryUpdated::class,
            fn (QuestionTypeMasteryUpdated $event): bool => $event->questionType === QuestionType::TrueFalseNotGiven && $event->mastery === 0.75 && $event->sampleSize === 4,
        );
        Event::assertDispatchedTimes(QuestionTypeMasteryUpdated::class, 2);
    }

    public function test_recording_the_same_attempt_again_changes_nothing(): void
    {
        $results = $this->results(QuestionType::TrueFalseNotGiven, right: 1, wrong: 1);
        $this->record(attemptId: 1, results: $results);

        $this->record(attemptId: 1, results: $results);

        $this->assertSame(2, QuestionOutcome::query()->count());
        $this->assertMastery(QuestionType::TrueFalseNotGiven, 0.5, 2);
        Event::assertDispatchedTimes(QuestionTypeMasteryUpdated::class, 1);
    }

    public function test_only_the_20_latest_answers_of_a_type_count(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-20 09:00:00'));
        $this->record(attemptId: 1, results: $this->results(QuestionType::ShortAnswer, right: 15, wrong: 0));
        $this->travelTo(CarbonImmutable::parse('2026-10-22 09:00:00'));
        $this->record(attemptId: 2, results: $this->results(QuestionType::ShortAnswer, right: 0, wrong: 10));

        // Latest 20: 10 wrong from attempt 2, then 10 of the 15 right from attempt 1.
        $this->assertMastery(QuestionType::ShortAnswer, 0.5, 20);
    }

    public function test_reports_a_weakness_when_a_type_becomes_weak_and_not_again(): void
    {
        $this->record(attemptId: 1, results: $this->results(QuestionType::MatchingFeatures, right: 2, wrong: 4));
        Event::assertNotDispatched(WeaknessIdentified::class);

        $this->travel(1)->hours();
        $this->record(attemptId: 2, results: $this->results(QuestionType::MatchingFeatures, right: 1, wrong: 2));
        Event::assertDispatched(
            WeaknessIdentified::class,
            fn (WeaknessIdentified $event): bool => $event->questionType === QuestionType::MatchingFeatures && $event->sampleSize === 9,
        );

        $this->travel(1)->hours();
        $this->record(attemptId: 3, results: $this->results(QuestionType::MatchingFeatures, right: 0, wrong: 1));
        Event::assertDispatchedTimes(WeaknessIdentified::class, 1);
    }

    public function test_learners_are_kept_apart(): void
    {
        $other = User::factory()->create();
        $this->record(attemptId: 1, results: $this->results(QuestionType::TrueFalseNotGiven, right: 0, wrong: 2), learner: $other);

        $this->record(attemptId: 2, results: $this->results(QuestionType::TrueFalseNotGiven, right: 2, wrong: 0));

        $this->assertMastery(QuestionType::TrueFalseNotGiven, 1.0, 2);
    }

    /**
     * @param  list<QuestionResult>  $results
     */
    private function record(int $attemptId, array $results, ?User $learner = null): void
    {
        app(RecordAttemptOutcomes::class)->execute(new RecordAttemptOutcomesData(
            learnerId: ($learner ?? $this->learner)->id,
            attemptId: $attemptId,
            results: $results,
            occurredAt: CarbonImmutable::now(),
        ));
    }

    /**
     * @return list<QuestionResult>
     */
    private function results(QuestionType $type, int $right, int $wrong): array
    {
        $results = [];
        foreach ([...array_fill(0, $right, true), ...array_fill(0, $wrong, false)] as $isCorrect) {
            $results[] = new QuestionResult($this->nextQuestionId++, $type, $isCorrect, null);
        }

        return $results;
    }

    private function assertMastery(QuestionType $type, float $mastery, int $sampleSize): void
    {
        $stored = QuestionTypeMastery::query()->ownedBy($this->learner->id)->where('question_type', $type)->sole();
        $this->assertSame($mastery, $stored->mastery);
        $this->assertSame($sampleSize, $stored->sample_size);
    }
}
