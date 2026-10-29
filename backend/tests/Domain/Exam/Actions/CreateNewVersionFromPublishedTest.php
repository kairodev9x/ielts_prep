<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use Domain\Exam\Actions\CreateNewVersionFromPublished;
use Domain\Exam\Actions\PublishExamVersion;
use Domain\Exam\Actions\RevisePassage;
use Domain\Exam\Actions\ReviseQuestion;
use Domain\Exam\Actions\ReviseQuestionGroup;
use Domain\Exam\Data\CreateNewVersionData;
use Domain\Exam\Data\PublishExamVersionData;
use Domain\Exam\Data\RevisePassageData;
use Domain\Exam\Data\ReviseQuestionData;
use Domain\Exam\Data\ReviseQuestionGroupData;
use Domain\Exam\Exceptions\ExamVersionNotPublished;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Exam\States\Draft;
use Domain\Exam\States\Published;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// ADR-0003, SPEC US-12 AC6: editing a published exam goes through a new draft version.
final class CreateNewVersionFromPublishedTest extends TestCase
{
    use RefreshDatabase;

    public function test_copies_a_published_version_into_the_next_draft(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();

        $draft = $this->newVersionFrom($published);

        $this->assertNotSame($published->id, $draft->id);
        $this->assertSame($published->exam_id, $draft->exam_id);
        $this->assertSame($published->learner_id, $draft->learner_id);
        $this->assertSame(2, $draft->number);
        $this->assertInstanceOf(Draft::class, $draft->state);
        $this->assertNull($draft->published_at);
        $this->assertSame($this->contentOf($published), $this->contentOf($draft));
    }

    public function test_the_copy_belongs_to_the_learner_at_every_level(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();

        $draft = $this->newVersionFrom($published);

        $this->assertSame(3, Section::query()->ownedBy($published->learner_id)->where('exam_version_id', $draft->id)->count());
        $this->assertSame(40, Question::query()->ownedBy($published->learner_id)->inVersion($draft->id)->count());
    }

    public function test_the_published_version_does_not_change_when_the_new_draft_is_edited(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();
        $before = $this->contentOf($published);
        $draft = $this->newVersionFrom($published);
        $learnerId = $draft->learner_id;

        $section = $draft->sections()->firstOrFail();
        app(RevisePassage::class)->execute(new RevisePassageData($learnerId, $section->id, 'Revised title', 'Revised passage.'));
        $group = QuestionGroup::query()->whereIn('section_id', $draft->sections()->select('id'))->where('question_type', QuestionType::SentenceCompletion)->firstOrFail();
        app(ReviseQuestionGroup::class)->execute(new ReviseQuestionGroupData($learnerId, $group->id, QuestionType::SummaryCompletion, 'Write ONE WORD ONLY.', null));
        $question = Question::query()->inVersion($draft->id)->where('number', 1)->firstOrFail();
        app(ReviseQuestion::class)->execute(new ReviseQuestionData($learnerId, $question->id, 'Revised statement.', null, ['NOT GIVEN']));

        $this->assertSame($before, $this->contentOf($published));
        $this->assertNotSame($before, $this->contentOf($draft));
        $this->assertInstanceOf(Published::class, ExamVersion::query()->findOrFail($published->id)->state);
    }

    public function test_the_new_draft_can_be_published_as_the_next_version(): void
    {
        $first = ExamVersion::factory()->withReadingTest()->published()->create();
        $second = $this->newVersionFrom($first);

        app(PublishExamVersion::class)->execute(new PublishExamVersionData($second->learner_id, $second->id));
        $third = $this->newVersionFrom(ExamVersion::query()->findOrFail($second->id));

        $this->assertSame([1, 2], ExamVersion::query()->where('exam_id', $first->exam_id)->published()->orderBy('number')->pluck('number')->all());
        $this->assertSame(3, $third->number);
    }

    public function test_returns_the_existing_draft_instead_of_a_second_one(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();
        $draft = $this->newVersionFrom($published);

        $again = $this->newVersionFrom($published);

        $this->assertSame($draft->id, $again->id);
        $this->assertSame(2, ExamVersion::query()->where('exam_id', $published->exam_id)->count());
    }

    public function test_a_draft_cannot_be_the_starting_point(): void
    {
        $draft = ExamVersion::factory()->withReadingTest()->create();

        $this->expectException(ExamVersionNotPublished::class);

        $this->newVersionFrom($draft);
    }

    public function test_cannot_start_from_another_learners_version(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();
        $other = ExamVersion::factory()->create();

        try {
            app(CreateNewVersionFromPublished::class)->execute(new CreateNewVersionData($other->learner_id, $published->id));
            $this->fail('Another learner should not find the version.');
        } catch (ModelNotFoundException) {
            $this->assertSame(1, ExamVersion::query()->where('exam_id', $published->exam_id)->count());
        }
    }

    private function newVersionFrom(ExamVersion $version): ExamVersion
    {
        return app(CreateNewVersionFromPublished::class)->execute(new CreateNewVersionData($version->learner_id, $version->id));
    }

    /**
     * Everything a learner sees of a version, without ids and timestamps.
     *
     * @return list<array<string, mixed>>
     */
    private function contentOf(ExamVersion $version): array
    {
        $fresh = ExamVersion::query()->with('sections.groups.questions')->findOrFail($version->id);

        return array_values($fresh->sections->map(fn (Section $section): array => [
            'position' => $section->position,
            'title' => $section->title,
            'passage' => $section->passage,
            'groups' => $section->groups->map(fn (QuestionGroup $group): array => [
                'position' => $group->position,
                'type' => $group->question_type->value,
                'instruction' => $group->instruction,
                'options' => $group->options,
                'questions' => $group->questions->map(fn (Question $question): array => [
                    'number' => $question->number,
                    'prompt' => $question->prompt,
                    'options' => $question->options,
                    'answer_key' => $question->answer_key?->toArray(),
                ])->all(),
            ])->all(),
        ])->all());
    }
}
