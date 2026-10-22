<?php

declare(strict_types=1);

namespace Tests\Domain\LearnerProfile;

use Domain\Exam\Models\ExamVersion;
use Domain\LearnerProfile\Models\QuestionOutcome;
use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Domain\Practice\Actions\SubmitAttempt;
use Domain\Practice\Data\SubmitAttemptData;
use Domain\Practice\Models\Attempt;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// End to end: Practice scores an attempt, LearnerProfile hears AttemptScored (ADR-0011).
final class ScoredAttemptUpdatesMasteryTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitting_an_attempt_updates_the_learners_mastery(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();
        $attempt = Attempt::factory()->forVersion($version)->create();

        app(SubmitAttempt::class)->execute(new SubmitAttemptData($attempt->learner_id, $attempt->id));

        $this->assertSame(40, QuestionOutcome::query()->ownedBy($attempt->learner_id)->where('attempt_id', $attempt->id)->count());
        // Nothing answered: every type of the test is at 0 with its questions as samples.
        $tfng = QuestionTypeMastery::query()->ownedBy($attempt->learner_id)->where('question_type', QuestionType::TrueFalseNotGiven)->sole();
        $this->assertSame(0.0, $tfng->mastery);
        $this->assertSame(7, $tfng->sample_size);
        $this->assertSame(8, QuestionTypeMastery::query()->ownedBy($attempt->learner_id)->count());
    }
}
