<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Readers;

use Carbon\CarbonImmutable;
use Domain\Exam\Actions\CreateNewVersionFromPublished;
use Domain\Exam\Actions\PublishExamVersion;
use Domain\Exam\Actions\ReviseQuestion;
use Domain\Exam\Contracts\Data\ExamVersionSnapshot;
use Domain\Exam\Contracts\Data\QuestionGroupSnapshot;
use Domain\Exam\Contracts\Data\QuestionSnapshot;
use Domain\Exam\Contracts\Data\SectionSnapshot;
use Domain\Exam\Contracts\Exceptions\PublishedExamNotFound;
use Domain\Exam\Contracts\PublishedExamReader;
use Domain\Exam\Data\CreateNewVersionData;
use Domain\Exam\Data\PublishExamVersionData;
use Domain\Exam\Data\ReviseQuestionData;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Readers\EloquentPublishedExamReader;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\Enums\Skill;
use Domain\Shared\ValueObjects\WordLimit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class EloquentPublishedExamReaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_the_implementation_of_the_contract(): void
    {
        $this->assertInstanceOf(EloquentPublishedExamReader::class, $this->app->make(PublishedExamReader::class));
    }

    public function test_reads_the_exam_and_version(): void
    {
        CarbonImmutable::setTestNow('2026-10-22 09:30:00');
        $version = $this->publishedReadingTest();

        $snapshot = $this->read($version->learner_id, $version->id);

        $this->assertSame($version->exam_id, $snapshot->examId);
        $this->assertSame($version->id, $snapshot->examVersionId);
        $this->assertSame(1, $snapshot->versionNumber);
        $this->assertSame($version->exam->title, $snapshot->title);
        $this->assertSame(Module::Academic, $snapshot->module);
        $this->assertSame(Skill::Reading, $snapshot->skill);
        $this->assertEquals(CarbonImmutable::parse('2026-10-22 09:30:00'), $snapshot->publishedAt);
    }

    public function test_keeps_the_structure_in_exam_order(): void
    {
        $version = $this->publishedReadingTest();

        $snapshot = $this->read($version->learner_id, $version->id);

        $this->assertSame([1, 2, 3], array_map(fn (SectionSnapshot $section): int => $section->position, $snapshot->sections));
        $this->assertSame(
            $version->sections->pluck('id')->all(),
            array_map(fn (SectionSnapshot $section): int => $section->id, $snapshot->sections),
        );
        $this->assertSame(self::at($version->sections, 0)->title, $snapshot->sections[0]->title);
        $this->assertSame(self::at($version->sections, 0)->passage, $snapshot->sections[0]->passage);
        $this->assertSame([1, 2], array_map(fn (QuestionGroupSnapshot $group): int => $group->position, $snapshot->sections[0]->groups));
        $this->assertSame(range(1, 40), array_map(fn (QuestionSnapshot $question): int => $question->number, $this->questionsOf($snapshot)));
        $this->assertSame(
            Question::query()->inVersion($version->id)->orderBy('number')->pluck('id')->all(),
            array_map(fn (QuestionSnapshot $question): int => $question->id, $this->questionsOf($snapshot)),
        );
    }

    public function test_questions_carry_their_type_answers_and_word_limit(): void
    {
        $version = $this->publishedReadingTest();

        $questions = $this->questionsOf($this->read($version->learner_id, $version->id));

        $trueFalse = $this->firstOfType($questions, QuestionType::TrueFalseNotGiven);
        $stored = Question::query()->findOrFail($trueFalse->id);
        $this->assertSame($stored->prompt, $trueFalse->prompt);
        $this->assertNotNull($stored->answer_key);
        $this->assertTrue($stored->answer_key->equals($trueFalse->answerKey));
        $this->assertTrue($trueFalse->answerKey->accepts(strtolower($stored->answer_key->accepted[0])));
        $this->assertNull($trueFalse->answerKey->wordLimit);

        // Sentence completion: "NO MORE THAN TWO WORDS".
        $completion = $this->firstOfType($questions, QuestionType::SentenceCompletion);
        $this->assertEquals(new WordLimit(2, false), $completion->answerKey->wordLimit);

        $multipleChoice = $this->firstOfType($questions, QuestionType::MultipleChoice);
        $this->assertSame(['A', 'B', 'C', 'D'], array_map(fn ($option): string => $option->label, $multipleChoice->options ?? []));
        $this->assertContains($multipleChoice->answerKey->accepted[0], ['A', 'B', 'C', 'D']);
    }

    public function test_groups_carry_their_instruction_and_shared_options(): void
    {
        $version = $this->publishedReadingTest();

        $snapshot = $this->read($version->learner_id, $version->id);

        $headings = $snapshot->sections[1]->groups[0];
        $this->assertSame(QuestionType::MatchingHeadings, $headings->questionType);
        $this->assertSame(self::at(self::at($version->sections, 1)->groups, 0)->instruction, $headings->instruction);
        $this->assertSame(['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii'], array_map(fn ($option): string => $option->label, $headings->options ?? []));
    }

    public function test_an_older_published_version_reads_as_it_was_published(): void
    {
        $first = $this->publishedReadingTest();
        $before = $this->read($first->learner_id, $first->id);

        $second = app(CreateNewVersionFromPublished::class)->execute(new CreateNewVersionData($first->learner_id, $first->id));
        $question = Question::query()->inVersion($second->id)->where('number', 1)->firstOrFail();
        app(ReviseQuestion::class)->execute(new ReviseQuestionData($first->learner_id, $question->id, 'Revised.', null, ['NOT GIVEN']));
        app(PublishExamVersion::class)->execute(new PublishExamVersionData($first->learner_id, $second->id));

        $this->assertEquals($before, $this->read($first->learner_id, $first->id));
        $this->assertSame('Revised.', $this->questionsOf($this->read($first->learner_id, $second->id))[0]->prompt);
    }

    public function test_a_draft_is_not_found(): void
    {
        $draft = ExamVersion::factory()->withReadingTest()->create();

        $this->expectException(PublishedExamNotFound::class);

        $this->read($draft->learner_id, $draft->id);
    }

    public function test_another_learners_exam_is_not_found(): void
    {
        $version = $this->publishedReadingTest();
        $other = ExamVersion::factory()->create();

        $this->expectException(PublishedExamNotFound::class);
        $this->expectExceptionMessage("No published exam version [{$version->id}] for this learner.");

        $this->read($other->learner_id, $version->id);
    }

    public function test_an_unknown_version_is_not_found(): void
    {
        $version = $this->publishedReadingTest();

        $this->expectException(PublishedExamNotFound::class);

        $this->read($version->learner_id, $version->id + 1000);
    }

    private function publishedReadingTest(): ExamVersion
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $version->publish();

        return ExamVersion::query()->with('exam', 'sections.groups')->findOrFail($version->id);
    }

    private function read(int $learnerId, int $versionId): ExamVersionSnapshot
    {
        return $this->app->make(PublishedExamReader::class)->read($learnerId, $versionId);
    }

    /**
     * @return list<QuestionSnapshot>
     */
    private function questionsOf(ExamVersionSnapshot $snapshot): array
    {
        $questions = [];
        foreach ($snapshot->sections as $section) {
            foreach ($section->groups as $group) {
                array_push($questions, ...$group->questions);
            }
        }

        return $questions;
    }

    /**
     * @param  list<QuestionSnapshot>  $questions
     */
    private function firstOfType(array $questions, QuestionType $type): QuestionSnapshot
    {
        foreach ($questions as $question) {
            if ($question->questionType === $type) {
                return $question;
            }
        }

        $this->fail("No {$type->value} question.");
    }
}
