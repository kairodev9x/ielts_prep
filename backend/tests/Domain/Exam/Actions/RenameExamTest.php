<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use App\Models\User;
use Domain\Exam\Actions\RenameExam;
use Domain\Exam\Data\RenameExamData;
use Domain\Exam\Exceptions\InvalidExamTitle;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-21.
final class RenameExamTest extends TestCase
{
    use RefreshDatabase;

    public function test_renames_a_published_exam_without_a_new_version(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();
        $exam = Exam::query()->findOrFail($version->exam_id);

        $renamed = app(RenameExam::class)->execute(new RenameExamData($exam->learner_id, $exam->id, '  Cambridge 18 – Test 1  '));

        $this->assertSame('Cambridge 18 – Test 1', $renamed->title);
        $this->assertSame('Cambridge 18 – Test 1', $exam->refresh()->title);
        $this->assertSame(1, ExamVersion::query()->where('exam_id', $exam->id)->count());
    }

    public function test_blank_title_is_rejected(): void
    {
        $exam = Exam::factory()->create(['title' => 'Kept']);

        try {
            app(RenameExam::class)->execute(new RenameExamData($exam->learner_id, $exam->id, '   '));
            $this->fail('A blank title was accepted.');
        } catch (InvalidExamTitle) {
            $this->assertSame('Kept', $exam->refresh()->title);
        }
    }

    public function test_another_learners_exam_is_not_found(): void
    {
        $exam = Exam::factory()->create(['title' => 'Kept']);

        $this->expectException(ModelNotFoundException::class);

        app(RenameExam::class)->execute(new RenameExamData(User::factory()->create()->id, $exam->id, 'Taken over'));
    }
}
