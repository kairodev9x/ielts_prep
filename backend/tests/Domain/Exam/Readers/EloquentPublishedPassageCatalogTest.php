<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Readers;

use Domain\Exam\Contracts\Data\PassageQuestion;
use Domain\Exam\Contracts\Data\PublishedPassage;
use Domain\Exam\Contracts\PublishedPassageCatalog;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Readers\EloquentPublishedPassageCatalog;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\Enums\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class EloquentPublishedPassageCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_the_implementation_of_the_contract(): void
    {
        $this->assertInstanceOf(EloquentPublishedPassageCatalog::class, $this->app->make(PublishedPassageCatalog::class));
    }

    public function test_lists_every_passage_of_a_published_test(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();
        $version->load('exam', 'sections');

        $passages = $this->catalog($version->learner_id);

        $this->assertCount(3, $passages);
        $this->assertSame([1, 2, 3], array_map(fn (PublishedPassage $passage): int => $passage->position, $passages));
        $this->assertSame($version->sections->pluck('id')->all(), array_map(fn (PublishedPassage $passage): int => $passage->sectionId, $passages));
        $this->assertSame($version->exam_id, $passages[0]->examId);
        $this->assertSame($version->exam->title, $passages[0]->examTitle);
        $this->assertSame($version->id, $passages[0]->examVersionId);
        $this->assertSame($version->sections->firstOrFail()->title, $passages[0]->title);
    }

    public function test_each_passage_lists_its_questions_with_their_type(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();

        $passages = $this->catalog($version->learner_id);

        $this->assertSame(
            Question::query()->inVersion($version->id)->orderBy('number')->limit(13)->pluck('id')->all(),
            array_map(fn (PassageQuestion $question): int => $question->id, $passages[0]->questions),
        );
        $this->assertSame(
            [...array_fill(0, 7, QuestionType::TrueFalseNotGiven), ...array_fill(0, 6, QuestionType::SentenceCompletion)],
            array_map(fn (PassageQuestion $question): QuestionType => $question->questionType, $passages[0]->questions),
        );
        $this->assertCount(13, $passages[1]->questions);
        $this->assertCount(14, $passages[2]->questions);
    }

    public function test_only_the_latest_published_version_of_an_exam_counts(): void
    {
        $first = ExamVersion::factory()->withReadingTest()->published()->create();
        $second = ExamVersion::factory()->withReadingTest()->published()->create(['exam_id' => $first->exam_id, 'number' => 2]);
        ExamVersion::factory()->withReadingTest()->create(['exam_id' => $first->exam_id, 'number' => 3]);

        $passages = $this->catalog($first->learner_id);

        $this->assertSame([$second->id], $this->versionIdsOf($passages));
    }

    public function test_an_exam_with_only_a_draft_has_no_passages(): void
    {
        $draft = ExamVersion::factory()->withReadingTest()->create();

        $this->assertSame([], $this->catalog($draft->learner_id));
    }

    public function test_lists_every_exam_of_the_learner_by_version(): void
    {
        $first = ExamVersion::factory()->withReadingTest()->published()->create();
        $exam = Exam::factory()->create(['learner_id' => $first->learner_id]);
        $second = ExamVersion::factory()->withReadingTest()->published()->create(['exam_id' => $exam->id]);

        $passages = $this->catalog($first->learner_id);

        $this->assertSame([$first->id, $second->id], $this->versionIdsOf($passages));
        $this->assertCount(6, $passages);
    }

    public function test_leaves_out_other_learners_exams(): void
    {
        $mine = ExamVersion::factory()->withReadingTest()->published()->create();
        ExamVersion::factory()->withReadingTest()->published()->create();

        $this->assertSame([$mine->id], $this->versionIdsOf($this->catalog($mine->learner_id)));
    }

    public function test_leaves_out_exams_of_other_skills(): void
    {
        $reading = ExamVersion::factory()->withReadingTest()->published()->create();
        $listening = Exam::factory()->create(['learner_id' => $reading->learner_id, 'skill' => Skill::Listening]);
        ExamVersion::factory()->withReadingTest()->published()->create(['exam_id' => $listening->id]);

        $this->assertSame([$reading->id], $this->versionIdsOf($this->catalog($reading->learner_id)));
    }

    /**
     * @return list<PublishedPassage>
     */
    private function catalog(int $learnerId): array
    {
        return $this->app->make(PublishedPassageCatalog::class)->forLearner($learnerId);
    }

    /**
     * @param  list<PublishedPassage>  $passages
     * @return list<int>
     */
    private function versionIdsOf(array $passages): array
    {
        return array_values(array_unique(array_map(fn (PublishedPassage $passage): int => $passage->examVersionId, $passages)));
    }
}
