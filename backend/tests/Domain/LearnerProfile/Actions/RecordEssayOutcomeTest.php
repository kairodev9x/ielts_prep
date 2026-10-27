<?php

declare(strict_types=1);

namespace Tests\Domain\LearnerProfile\Actions;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\Assessment\Actions\SubmitEssay;
use Domain\Assessment\Data\SubmitEssayData;
use Domain\LearnerProfile\Actions\RecordEssayOutcome;
use Domain\LearnerProfile\Data\RecordEssayOutcomeData;
use Domain\LearnerProfile\Events\CriterionMasteryUpdated;
use Domain\LearnerProfile\Events\CriterionWeaknessIdentified;
use Domain\LearnerProfile\Models\CriterionMastery;
use Domain\LearnerProfile\Models\CriterionOutcome;
use Domain\Shared\Enums\WritingCriterion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

// ADR-0011, SPEC US-50 AC5.
final class RecordEssayOutcomeTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->learner = User::factory()->create();
    }

    public function test_records_the_bands_and_the_average_of_each_criterion(): void
    {
        Event::fake([CriterionMasteryUpdated::class, CriterionWeaknessIdentified::class]);

        $this->record(1, grammar: 6.0, others: 7.0);
        $this->travel(1)->days();
        $this->record(2, grammar: 6.5, others: 7.0);

        $this->assertSame(8, CriterionOutcome::query()->ownedBy($this->learner->id)->count());
        $grammar = CriterionMastery::query()->ownedBy($this->learner->id)->where('criterion', WritingCriterion::GrammaticalRange)->sole();
        $this->assertSame(6.25, $grammar->average_band);
        $this->assertSame(2, $grammar->sample_size);
        Event::assertDispatchedTimes(CriterionMasteryUpdated::class, 8);
    }

    public function test_recording_the_same_essay_again_changes_nothing(): void
    {
        Event::fake([CriterionMasteryUpdated::class, CriterionWeaknessIdentified::class]);
        $this->record(1, grammar: 6.0, others: 7.0);

        $this->record(1, grammar: 6.0, others: 7.0);

        $this->assertSame(4, CriterionOutcome::query()->count());
        Event::assertDispatchedTimes(CriterionMasteryUpdated::class, 4);
    }

    public function test_reports_a_criterion_weakness_once_it_appears_and_not_again(): void
    {
        Event::fake([CriterionMasteryUpdated::class, CriterionWeaknessIdentified::class]);

        $this->record(1, grammar: 5.5, others: 7.0);
        $this->travel(1)->days();
        $this->record(2, grammar: 5.5, others: 7.0);
        Event::assertNotDispatched(CriterionWeaknessIdentified::class);

        $this->travel(1)->days();
        $this->record(3, grammar: 5.5, others: 7.0);
        Event::assertDispatched(
            CriterionWeaknessIdentified::class,
            fn (CriterionWeaknessIdentified $event): bool => $event->criterion === WritingCriterion::GrammaticalRange && $event->averageBand === 5.5,
        );

        $this->travel(1)->days();
        $this->record(4, grammar: 5.5, others: 7.0);
        Event::assertDispatchedTimes(CriterionWeaknessIdentified::class, 1);
    }

    public function test_a_graded_essay_updates_the_profile_end_to_end(): void
    {
        $submission = app(SubmitEssay::class)->execute(new SubmitEssayData($this->learner->id, 'Discuss both views.', 'Public transport matters more than roads.'));

        $this->assertSame(4, CriterionOutcome::query()->ownedBy($this->learner->id)->where('submission_id', $submission->id)->count());
        $this->assertSame(4, CriterionMastery::query()->ownedBy($this->learner->id)->count());
    }

    private function record(int $submissionId, float $grammar, float $others): void
    {
        app(RecordEssayOutcome::class)->execute(new RecordEssayOutcomeData(
            learnerId: $this->learner->id,
            submissionId: $submissionId,
            criterionBands: [
                'task_response' => $others,
                'coherence_cohesion' => $others,
                'lexical_resource' => $others,
                'grammatical_range' => $grammar,
            ],
            occurredAt: CarbonImmutable::now(),
        ));
    }
}
