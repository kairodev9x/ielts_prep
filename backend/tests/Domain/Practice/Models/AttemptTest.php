<?php

declare(strict_types=1);

namespace Tests\Domain\Practice\Models;

use Carbon\CarbonImmutable;
use Domain\Exam\Models\ExamVersion;
use Domain\Practice\Enums\AttemptMode;
use Domain\Practice\Models\Attempt;
use Domain\Practice\Models\AttemptAnswer;
use Domain\Practice\States\InProgress;
use Domain\Practice\States\Scored;
use Domain\Shared\ValueObjects\Band;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AttemptTest extends TestCase
{
    use RefreshDatabase;

    public function test_stores_a_test_attempt_with_its_deadline(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-23 09:00:00'));
        $version = ExamVersion::factory()->published()->create();

        $attempt = Attempt::factory()->forVersion($version)->create();

        $stored = Attempt::query()->findOrFail($attempt->id);
        $this->assertSame($version->id, $stored->exam_version_id);
        $this->assertSame($version->learner_id, $stored->learner_id);
        $this->assertSame(AttemptMode::Test, $stored->mode);
        $this->assertInstanceOf(InProgress::class, $stored->state);
        $this->assertNull($stored->section_id);
        $this->assertEquals(CarbonImmutable::parse('2026-10-23 09:00:00'), $stored->started_at);
        $this->assertEquals(CarbonImmutable::parse('2026-10-23 10:00:00'), $stored->deadline);
    }

    public function test_a_practice_attempt_has_a_section_and_no_deadline(): void
    {
        $attempt = Attempt::factory()->practice(sectionId: 5)->create();

        $stored = Attempt::query()->findOrFail($attempt->id);
        $this->assertSame(AttemptMode::Practice, $stored->mode);
        $this->assertSame(5, $stored->section_id);
        $this->assertNull($stored->deadline);
    }

    public function test_keeps_the_score_and_band(): void
    {
        $attempt = Attempt::factory()->scored(rawScore: 33, questionCount: 40, band: new Band(7.5))->create();

        $stored = Attempt::query()->findOrFail($attempt->id);
        $this->assertInstanceOf(Scored::class, $stored->state);
        $this->assertSame(33, $stored->raw_score);
        $this->assertSame(40, $stored->question_count);
        $this->assertEquals(new Band(7.5), $stored->band);
    }

    public function test_has_one_answer_per_question(): void
    {
        $attempt = Attempt::factory()->create();
        AttemptAnswer::factory()->for($attempt)->create(['learner_id' => $attempt->learner_id, 'question_id' => 7]);

        $this->expectException(UniqueConstraintViolationException::class);

        AttemptAnswer::factory()->for($attempt)->create(['learner_id' => $attempt->learner_id, 'question_id' => 7]);
    }

    public function test_answers_belong_to_the_attempt_and_its_learner(): void
    {
        $attempt = Attempt::factory()->create();
        AttemptAnswer::factory()->count(2)->for($attempt)->create();

        $this->assertCount(2, $attempt->answers);
        $this->assertSame([$attempt->learner_id], $attempt->answers->pluck('learner_id')->unique()->values()->all());
    }

    public function test_query_builder_filters_by_learner_and_state(): void
    {
        $mine = Attempt::factory()->create();
        Attempt::factory()->scored()->create(['learner_id' => $mine->learner_id, 'exam_version_id' => $mine->exam_version_id]);
        Attempt::factory()->create();

        $this->assertSame(
            [$mine->id],
            Attempt::query()->ownedBy($mine->learner_id)->inProgress()->pluck('id')->all(),
        );
    }
}
