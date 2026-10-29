<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use App\Models\User;
use Domain\Exam\Actions\StartBlankExamDraft;
use Domain\Exam\Contracts\Exceptions\InvalidExamDraft;
use Domain\Exam\Data\StartBlankExamDraftData;
use Domain\Exam\Events\ExamDraftCreated;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;
use Domain\Exam\States\Draft;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

// SPEC US-13 AC2.
final class StartBlankExamDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_reading_draft_with_three_empty_passages(): void
    {
        $learner = User::factory()->create();

        $version = $this->start($learner->id, '  My own test  ', Module::GeneralTraining);

        $this->assertSame($learner->id, $version->learner_id);
        $this->assertSame(1, $version->number);
        $this->assertInstanceOf(Draft::class, $version->state);
        $exam = Exam::query()->findOrFail($version->exam_id);
        $this->assertSame('My own test', $exam->title);
        $this->assertSame(Module::GeneralTraining, $exam->module);
        $this->assertSame(Skill::Reading, $exam->skill);

        $sections = $version->sections()->with('groups')->get();
        $this->assertSame([1, 2, 3], $sections->pluck('position')->all());
        foreach ($sections as $section) {
            $this->assertNull($section->title);
            $this->assertNull($section->passage);
            $this->assertCount(0, $section->groups);
            $this->assertSame($learner->id, $section->learner_id);
        }
    }

    public function test_announces_the_new_draft(): void
    {
        Event::fake([ExamDraftCreated::class]);
        $learner = User::factory()->create();

        $version = $this->start($learner->id, 'My own test');

        Event::assertDispatched(
            ExamDraftCreated::class,
            fn (ExamDraftCreated $event): bool => $event->examVersionId === $version->id && $event->learnerId === $learner->id,
        );
    }

    public function test_a_blank_title_is_refused(): void
    {
        $learner = User::factory()->create();

        try {
            $this->start($learner->id, '   ');
            $this->fail('A blank title was accepted.');
        } catch (InvalidExamDraft) {
            $this->assertSame(0, Exam::query()->count());
            $this->assertSame(0, Section::query()->count());
        }
    }

    private function start(int $learnerId, string $title, Module $module = Module::Academic): ExamVersion
    {
        return $this->app->make(StartBlankExamDraft::class)->execute(new StartBlankExamDraftData($learnerId, $title, $module));
    }
}
