<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\Exam\Actions\ArchiveExam;
use Domain\Exam\Actions\RestoreExam;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-22, ADR-0021.
final class ArchiveExamTest extends TestCase
{
    use RefreshDatabase;

    public function test_archiving_hides_the_exam_and_keeps_its_versions(): void
    {
        CarbonImmutable::setTestNow('2026-10-30 09:00:00');
        $version = ExamVersion::factory()->withReadingTest()->published()->create();

        $exam = app(ArchiveExam::class)->execute($version->learner_id, $version->exam_id);

        $this->assertEquals(CarbonImmutable::parse('2026-10-30 09:00:00'), $exam->refresh()->archived_at);
        $this->assertTrue(ExamVersion::query()->whereKey($version->id)->exists());
        $this->assertSame([], Exam::query()->libraryOf($version->learner_id)->pluck('id')->all());
        $this->assertSame([$exam->id], Exam::query()->libraryOf($version->learner_id, archived: true)->pluck('id')->all());
    }

    public function test_archiving_again_keeps_the_first_date(): void
    {
        $exam = Exam::factory()->create(['archived_at' => '2026-10-01 08:00:00']);
        CarbonImmutable::setTestNow('2026-10-30 09:00:00');

        app(ArchiveExam::class)->execute($exam->learner_id, $exam->id);

        $this->assertEquals(CarbonImmutable::parse('2026-10-01 08:00:00'), $exam->refresh()->archived_at);
    }

    public function test_restoring_puts_the_exam_back_in_the_library(): void
    {
        $exam = Exam::factory()->create(['archived_at' => now()]);

        app(RestoreExam::class)->execute($exam->learner_id, $exam->id);

        $this->assertNull($exam->refresh()->archived_at);
        $this->assertSame([$exam->id], Exam::query()->libraryOf($exam->learner_id)->pluck('id')->all());
    }

    public function test_another_learners_exam_is_not_found(): void
    {
        $exam = Exam::factory()->create();

        try {
            app(ArchiveExam::class)->execute(User::factory()->create()->id, $exam->id);
            $this->fail('Another learner archived the exam.');
        } catch (ModelNotFoundException) {
            $this->assertNull($exam->refresh()->archived_at);
        }

        $this->expectException(ModelNotFoundException::class);
        app(RestoreExam::class)->execute(User::factory()->create()->id, $exam->id);
    }
}
