<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use Domain\Exam\Actions\RevisePassage;
use Domain\Exam\Data\RevisePassageData;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RevisePassageTest extends TestCase
{
    use RefreshDatabase;

    public function test_revises_the_title_and_passage_of_a_draft_section(): void
    {
        $section = $this->firstSectionOf(ExamVersion::factory()->withReadingTest()->create());

        $this->revise($section, 'The history of glass', "First paragraph.\n\nSecond paragraph.");

        $stored = Section::query()->findOrFail($section->id);
        $this->assertSame('The history of glass', $stored->title);
        $this->assertSame("First paragraph.\n\nSecond paragraph.", $stored->passage);
    }

    public function test_can_clear_the_title(): void
    {
        $section = $this->firstSectionOf(ExamVersion::factory()->withReadingTest()->create());

        $this->revise($section, null, 'Text.');

        $this->assertNull(Section::query()->findOrFail($section->id)->title);
    }

    public function test_cannot_revise_another_learners_section(): void
    {
        $section = $this->firstSectionOf(ExamVersion::factory()->withReadingTest()->create());
        $other = ExamVersion::factory()->create();

        try {
            app(RevisePassage::class)->execute(new RevisePassageData($other->learner_id, $section->id, 'Changed', 'Changed'));
            $this->fail('Another learner should not find the section.');
        } catch (ModelNotFoundException) {
            $this->assertUnchanged($section);
        }
    }

    public function test_cannot_revise_a_published_version(): void
    {
        $section = $this->firstSectionOf(ExamVersion::factory()->withReadingTest()->published()->create());

        try {
            $this->revise($section, 'Changed', 'Changed');
            $this->fail('A published version should not change.');
        } catch (ExamVersionAlreadyPublished) {
            $this->assertUnchanged($section);
        }
    }

    private function revise(Section $section, ?string $title, ?string $passage): Section
    {
        return app(RevisePassage::class)->execute(new RevisePassageData($section->learner_id, $section->id, $title, $passage));
    }

    private function firstSectionOf(ExamVersion $version): Section
    {
        return $version->sections()->firstOrFail();
    }

    private function assertUnchanged(Section $section): void
    {
        $stored = Section::query()->findOrFail($section->id);
        $this->assertSame($section->title, $stored->title);
        $this->assertSame($section->passage, $stored->passage);
    }
}
