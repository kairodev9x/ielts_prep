<?php

declare(strict_types=1);

namespace Tests\Domain\Practice\Actions;

use Carbon\CarbonImmutable;
use Domain\Exam\Contracts\Exceptions\PublishedExamNotFound;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;
use Domain\Practice\Actions\StartAttempt;
use Domain\Practice\Data\StartAttemptData;
use Domain\Practice\Enums\AttemptMode;
use Domain\Practice\Events\AttemptStarted;
use Domain\Practice\Exceptions\InvalidAttempt;
use Domain\Practice\Models\Attempt;
use Domain\Practice\States\InProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

// ADR-0007, SPEC US-30, US-31.
final class StartAttemptTest extends TestCase
{
    use RefreshDatabase;

    private ExamVersion $version;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([AttemptStarted::class]);
        $this->travelTo(CarbonImmutable::parse('2026-10-22 09:00:00'));
        $this->version = ExamVersion::factory()->withReadingTest()->published()->create();
    }

    public function test_a_test_attempt_covers_the_exam_with_a_60_minute_deadline(): void
    {
        $attempt = $this->start(AttemptMode::Test);

        $stored = Attempt::query()->findOrFail($attempt->id);
        $this->assertSame($this->version->learner_id, $stored->learner_id);
        $this->assertSame($this->version->id, $stored->exam_version_id);
        $this->assertSame(AttemptMode::Test, $stored->mode);
        $this->assertNull($stored->section_id);
        $this->assertInstanceOf(InProgress::class, $stored->state);
        $this->assertEquals(CarbonImmutable::parse('2026-10-22 09:00:00'), $stored->started_at);
        $this->assertEquals(CarbonImmutable::parse('2026-10-22 10:00:00'), $stored->deadline);
        Event::assertDispatched(
            AttemptStarted::class,
            fn (AttemptStarted $event): bool => $event->attemptId === $attempt->id && $event->mode === 'test',
        );
    }

    public function test_a_practice_attempt_covers_one_section_without_a_deadline(): void
    {
        $section = $this->section(2);

        $attempt = $this->start(AttemptMode::Practice, $section->id);

        $this->assertSame($section->id, $attempt->section_id);
        $this->assertNull($attempt->deadline);
        $this->assertSame(AttemptMode::Practice, $attempt->mode);
    }

    public function test_continues_the_attempt_already_in_progress(): void
    {
        $first = $this->start(AttemptMode::Test);
        $this->travel(5)->minutes();

        $again = $this->start(AttemptMode::Test);

        $this->assertSame($first->id, $again->id);
        $this->assertFalse($again->wasRecentlyCreated);
        $this->assertEquals(CarbonImmutable::parse('2026-10-22 10:00:00'), $again->deadline);
        $this->assertSame(1, Attempt::query()->count());
        Event::assertDispatchedTimes(AttemptStarted::class, 1);
    }

    public function test_another_section_or_mode_starts_a_separate_attempt(): void
    {
        $passage1 = $this->start(AttemptMode::Practice, $this->section(1)->id);
        $passage2 = $this->start(AttemptMode::Practice, $this->section(2)->id);
        $test = $this->start(AttemptMode::Test);

        $this->assertCount(3, array_unique([$passage1->id, $passage2->id, $test->id]));
    }

    public function test_starts_again_once_the_previous_attempt_was_submitted(): void
    {
        $first = $this->start(AttemptMode::Test);
        Attempt::query()->whereKey($first->id)->update(['state' => 'submitted']);

        $second = $this->start(AttemptMode::Test);

        $this->assertNotSame($first->id, $second->id);
    }

    public function test_refuses_a_draft_version(): void
    {
        $draft = ExamVersion::factory()->withReadingTest()->create(['learner_id' => $this->version->learner_id]);

        $this->expectException(PublishedExamNotFound::class);

        $this->start(AttemptMode::Test, versionId: $draft->id);
    }

    public function test_refuses_another_learners_version(): void
    {
        $theirs = ExamVersion::factory()->withReadingTest()->published()->create();

        $this->expectException(PublishedExamNotFound::class);

        $this->start(AttemptMode::Test, versionId: $theirs->id);
    }

    public function test_practice_needs_a_section(): void
    {
        $this->expectExceptionObject(InvalidAttempt::practiceNeedsSection());

        $this->start(AttemptMode::Practice);
    }

    public function test_practice_section_must_belong_to_the_version(): void
    {
        $other = ExamVersion::factory()->withReadingTest()->published()->create(['learner_id' => $this->version->learner_id]);
        $foreignSection = Section::query()->where('exam_version_id', $other->id)->firstOrFail();

        try {
            $this->start(AttemptMode::Practice, $foreignSection->id);
            $this->fail('A section of another version was accepted.');
        } catch (InvalidAttempt) {
            $this->assertSame(0, Attempt::query()->count());
        }
    }

    public function test_a_test_takes_no_section(): void
    {
        $this->expectExceptionObject(InvalidAttempt::testTakesWholeExam());

        $this->start(AttemptMode::Test, $this->section(1)->id);
    }

    private function start(AttemptMode $mode, ?int $sectionId = null, ?int $versionId = null): Attempt
    {
        return app(StartAttempt::class)->execute(new StartAttemptData(
            learnerId: $this->version->learner_id,
            examVersionId: $versionId ?? $this->version->id,
            mode: $mode,
            sectionId: $sectionId,
        ));
    }

    private function section(int $position): Section
    {
        return Section::query()->where('exam_version_id', $this->version->id)->where('position', $position)->firstOrFail();
    }
}
