<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Readers;

use Domain\Exam\Contracts\Data\PassageQuestionSnapshot;
use Domain\Exam\Contracts\Data\PublishedPassageSnapshot;
use Domain\Exam\Contracts\PublishedPassageReader;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Readers\EloquentPublishedPassageReader;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\Enums\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class EloquentPublishedPassageReaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_the_implementation_of_the_contract(): void
    {
        $this->assertInstanceOf(EloquentPublishedPassageReader::class, $this->app->make(PublishedPassageReader::class));
    }

    public function test_lists_every_passage_of_a_published_test(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();
        $version->load('exam', 'sections');

        $passages = $this->passagesOf($version->learner_id);

        $this->assertCount(3, $passages);
        $this->assertSame([1, 2, 3], array_map(fn (PublishedPassageSnapshot $passage): int => $passage->position, $passages));
        $this->assertSame($version->sections->pluck('id')->all(), array_map(fn (PublishedPassageSnapshot $passage): int => $passage->sectionId, $passages));
        $this->assertSame($version->exam_id, $passages[0]->examId);
        $this->assertSame($version->exam->title, $passages[0]->examTitle);
        $this->assertSame($version->id, $passages[0]->examVersionId);
        $this->assertSame($version->sections->firstOrFail()->title, $passages[0]->title);
    }

    public function test_each_passage_lists_its_questions_with_their_type(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();

        $passages = $this->passagesOf($version->learner_id);

        $this->assertSame(
            Question::query()->inVersion($version->id)->orderBy('number')->limit(13)->pluck('id')->all(),
            array_map(fn (PassageQuestionSnapshot $question): int => $question->id, $passages[0]->questions),
        );
        $this->assertSame(
            [...array_fill(0, 7, QuestionType::TrueFalseNotGiven), ...array_fill(0, 6, QuestionType::SentenceCompletion)],
            array_map(fn (PassageQuestionSnapshot $question): QuestionType => $question->questionType, $passages[0]->questions),
        );
        $this->assertCount(13, $passages[1]->questions);
        $this->assertCount(14, $passages[2]->questions);
    }

    public function test_only_the_latest_published_version_of_an_exam_counts(): void
    {
        $first = ExamVersion::factory()->withReadingTest()->published()->create();
        $second = ExamVersion::factory()->withReadingTest()->published()->create(['exam_id' => $first->exam_id, 'number' => 2]);
        ExamVersion::factory()->withReadingTest()->create(['exam_id' => $first->exam_id, 'number' => 3]);

        $passages = $this->passagesOf($first->learner_id);

        $this->assertSame([$second->id], $this->versionIdsOf($passages));
    }

    public function test_an_exam_with_only_a_draft_has_no_passages(): void
    {
        $draft = ExamVersion::factory()->withReadingTest()->create();

        $this->assertSame([], $this->passagesOf($draft->learner_id));
    }

    public function test_lists_every_exam_of_the_learner_by_version(): void
    {
        $first = ExamVersion::factory()->withReadingTest()->published()->create();
        $exam = Exam::factory()->create(['learner_id' => $first->learner_id]);
        $second = ExamVersion::factory()->withReadingTest()->published()->create(['exam_id' => $exam->id]);

        $passages = $this->passagesOf($first->learner_id);

        $this->assertSame([$first->id, $second->id], $this->versionIdsOf($passages));
        $this->assertCount(6, $passages);
    }

    public function test_leaves_out_other_learners_exams(): void
    {
        $mine = ExamVersion::factory()->withReadingTest()->published()->create();
        ExamVersion::factory()->withReadingTest()->published()->create();

        $this->assertSame([$mine->id], $this->versionIdsOf($this->passagesOf($mine->learner_id)));
    }

    public function test_leaves_out_exams_of_other_skills(): void
    {
        $reading = ExamVersion::factory()->withReadingTest()->published()->create();
        $listening = Exam::factory()->create(['learner_id' => $reading->learner_id, 'skill' => Skill::Listening]);
        ExamVersion::factory()->withReadingTest()->published()->create(['exam_id' => $listening->id]);

        $this->assertSame([$reading->id], $this->versionIdsOf($this->passagesOf($reading->learner_id)));
    }

    public function test_leaves_out_archived_exams(): void
    {
        $kept = ExamVersion::factory()->withReadingTest()->published()->create();
        $archived = Exam::factory()->create(['learner_id' => $kept->learner_id, 'archived_at' => now()]);
        ExamVersion::factory()->withReadingTest()->published()->create(['exam_id' => $archived->id]);

        $this->assertSame([$kept->id], $this->versionIdsOf($this->passagesOf($kept->learner_id)));
    }

    /**
     * @return list<PublishedPassageSnapshot>
     */
    private function passagesOf(int $learnerId): array
    {
        return $this->app->make(PublishedPassageReader::class)->read($learnerId);
    }

    /**
     * @param  list<PublishedPassageSnapshot>  $passages
     * @return list<int>
     */
    private function versionIdsOf(array $passages): array
    {
        return array_values(array_unique(array_map(fn (PublishedPassageSnapshot $passage): int => $passage->examVersionId, $passages)));
    }
}
