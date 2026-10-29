<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use App\Models\User;
use Domain\Exam\Actions\CreateExamDraft;
use Domain\Exam\Contracts\CreatesExamDraft;
use Domain\Exam\Contracts\Data\ExamDraftData;
use Domain\Exam\Contracts\Data\OptionData;
use Domain\Exam\Contracts\Data\QuestionDraftData;
use Domain\Exam\Contracts\Data\QuestionGroupDraftData;
use Domain\Exam\Contracts\Data\SectionDraftData;
use Domain\Exam\Contracts\Exceptions\InvalidExamDraft;
use Domain\Exam\Events\ExamDraftCreated;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Exam\States\Draft;
use Domain\Exam\States\Published;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\Enums\Skill;
use Domain\Shared\ValueObjects\AnswerKey;
use Domain\Shared\ValueObjects\WordLimit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CreateExamDraftTest extends TestCase
{
    use RefreshDatabase;

    private const string TFNG = 'Do the following statements agree with the information given in the passage? Write TRUE, FALSE or NOT GIVEN.';

    private const string TWO_WORDS = 'Complete the sentences below. Choose NO MORE THAN TWO WORDS from the passage for each answer.';

    private const string ONE_WORD_AND_OR_A_NUMBER = 'Complete the summary below. Write ONE WORD AND/OR A NUMBER for each answer.';

    public function test_is_the_implementation_of_the_contract(): void
    {
        $this->assertInstanceOf(CreateExamDraft::class, $this->app->make(CreatesExamDraft::class));
    }

    public function test_creates_an_exam_with_a_first_draft_version(): void
    {
        $learner = User::factory()->create();

        $versionId = $this->createDraft($this->readingTest($learner->id));

        $version = ExamVersion::query()->with('exam')->findOrFail($versionId);
        $this->assertInstanceOf(Draft::class, $version->state);
        $this->assertSame(1, $version->number);
        $this->assertNull($version->published_at);
        $this->assertSame('Cambridge 18 – Test 1 – Reading', $version->exam->title);
        $this->assertSame(Module::Academic, $version->exam->module);
        $this->assertSame(Skill::Reading, $version->exam->skill);
    }

    public function test_keeps_sections_groups_and_questions_in_exam_order(): void
    {
        $learner = User::factory()->create();

        $version = $this->loadVersion($this->createDraft($this->readingTest($learner->id)));

        $this->assertSame([1, 2, 3], $version->sections->pluck('position')->all());
        $this->assertSame(['Passage 1', 'Passage 2', 'Passage 3'], $version->sections->pluck('title')->all());
        $this->assertSame('Text of passage 2.', self::at($version->sections, 1)->passage);
        foreach ($version->sections as $section) {
            $this->assertSame([1, 2], $section->groups->pluck('position')->all());
        }
        $this->assertSame(
            range(1, 40),
            $version->sections->flatMap(fn (Section $section) => $section->groups)
                ->flatMap(fn (QuestionGroup $group) => $group->questions)
                ->pluck('number')->all(),
        );
    }

    public function test_stores_every_record_for_the_learner(): void
    {
        $learner = User::factory()->create();

        $versionId = $this->createDraft($this->readingTest($learner->id));

        $this->assertSame(1, Exam::query()->ownedBy($learner->id)->count());
        $this->assertSame(1, ExamVersion::query()->ownedBy($learner->id)->count());
        $this->assertSame(3, Section::query()->ownedBy($learner->id)->count());
        $this->assertSame(6, QuestionGroup::query()->ownedBy($learner->id)->count());
        $this->assertSame(40, Question::query()->ownedBy($learner->id)->inVersion($versionId)->count());
    }

    public function test_stores_types_instructions_and_options(): void
    {
        $learner = User::factory()->create();

        $version = $this->loadVersion($this->createDraft($this->readingTest($learner->id)));

        $headings = self::at(self::at($version->sections, 1)->groups, 0);
        $this->assertSame(QuestionType::MatchingHeadings, $headings->question_type);
        $this->assertSame('Choose the correct heading for each paragraph from the list of headings below.', $headings->instruction);
        // MySQL JSON columns do not keep key order, so compare without it.
        $this->assertEquals(
            [['label' => 'i', 'text' => 'Early experiments'], ['label' => 'ii', 'text' => 'A change of direction']],
            $headings->options,
        );

        $multipleChoice = self::at(self::at(self::at($version->sections, 2)->groups, 0)->questions, 0);
        $this->assertSame('What does the writer say about the study?', $multipleChoice->prompt);
        $this->assertSame(['A', 'B', 'C', 'D'], array_column($multipleChoice->options ?? [], 'label'));
        $this->assertNull(self::at(self::at($version->sections, 0)->groups, 0)->options);
    }

    public function test_answer_keys_take_the_word_limit_of_their_group(): void
    {
        $learner = User::factory()->create();

        $version = $this->loadVersion($this->createDraft($this->readingTest($learner->id)));
        $answerOf = fn (int $section, int $group, int $question): ?AnswerKey => self::at(self::at(self::at($version->sections, $section)->groups, $group)->questions, $question)->answer_key;

        $trueFalse = $answerOf(0, 0, 0);
        $this->assertNotNull($trueFalse);
        $this->assertSame(['TRUE'], $trueFalse->accepted);
        $this->assertNull($trueFalse->wordLimit);

        $completion = $answerOf(0, 1, 0);
        $this->assertNotNull($completion);
        $this->assertSame(['solar panels', 'solar cells'], $completion->accepted);
        $this->assertEquals(new WordLimit(2, false), $completion->wordLimit);

        $notes = $answerOf(1, 1, 0);
        $this->assertNotNull($notes);
        $this->assertTrue($notes->accepts('1,500 Years'));
        $this->assertEquals(new WordLimit(1, true), $notes->wordLimit);
    }

    public function test_a_question_without_answers_is_stored_without_an_answer_key(): void
    {
        $learner = User::factory()->create();
        $draft = $this->draft($learner->id, [
            $this->section([
                $this->group(QuestionType::TrueFalseNotGiven, self::TFNG, [
                    new QuestionDraftData(number: 1, prompt: 'Known.', acceptedAnswers: ['TRUE']),
                    new QuestionDraftData(number: 2, prompt: 'Unknown.'),
                ]),
            ]),
        ]);

        $questions = Question::query()->inVersion($this->createDraft($draft))->orderBy('number')->get();

        $this->assertNotNull(self::at($questions, 0)->answer_key);
        $this->assertNull(self::at($questions, 1)->answer_key);
    }

    public function test_an_incomplete_draft_is_stored_but_cannot_be_published_yet(): void
    {
        $learner = User::factory()->create();
        $draft = $this->draft($learner->id, [
            $this->section([$this->group(QuestionType::TrueFalseNotGiven, self::TFNG, $this->trueFalseQuestions(1, 3))]),
        ]);

        $version = ExamVersion::query()->findOrFail($this->createDraft($draft));

        $this->assertInstanceOf(Draft::class, $version->state);
        $this->assertSame(3, Question::query()->inVersion($version->id)->count());
    }

    public function test_a_complete_draft_can_be_published(): void
    {
        $learner = User::factory()->create();
        $version = ExamVersion::query()->findOrFail($this->createDraft($this->readingTest($learner->id)));

        $version->publish();

        $this->assertInstanceOf(Published::class, $version->state);
    }

    public function test_announces_the_new_draft_after_commit(): void
    {
        Event::fake([ExamDraftCreated::class]);
        $learner = User::factory()->create();

        $versionId = $this->createDraft($this->readingTest($learner->id));

        $examId = ExamVersion::query()->findOrFail($versionId)->exam_id;
        Event::assertDispatchedTimes(ExamDraftCreated::class, 1);
        Event::assertDispatched(
            ExamDraftCreated::class,
            fn (ExamDraftCreated $event): bool => $event->learnerId === $learner->id
                && $event->examId === $examId
                && $event->examVersionId === $versionId,
        );
    }

    public function test_builds_from_plain_arrays(): void
    {
        $learner = User::factory()->create();

        $draft = ExamDraftData::from([
            'learnerId' => $learner->id,
            'title' => 'Cambridge 18 – Test 1 – Reading',
            'module' => 'academic',
            'skill' => 'reading',
            'sections' => [[
                'title' => 'Passage 1',
                'passage' => 'Text.',
                'groups' => [[
                    'questionType' => 'multiple_choice_multi',
                    'instruction' => 'Choose TWO letters, A–E.',
                    'options' => [['label' => 'A', 'text' => 'First'], ['label' => 'B', 'text' => 'Second']],
                    'questions' => [['number' => 1, 'acceptedAnswers' => ['A']], ['number' => 2, 'acceptedAnswers' => ['B']]],
                ]],
            ]],
        ]);

        $questions = Question::query()->inVersion($this->createDraft($draft))->orderBy('number')->get();
        $this->assertSame(['A'], self::at($questions, 0)->answer_key?->accepted);
        $this->assertSame(['B'], self::at($questions, 1)->answer_key?->accepted);
    }

    /**
     * @return iterable<string, array{\Closure(int): ExamDraftData, string}>
     */
    public static function invalidDrafts(): iterable
    {
        $tfng = fn (int ...$numbers): QuestionGroupDraftData => new QuestionGroupDraftData(
            QuestionType::TrueFalseNotGiven,
            self::TFNG,
            array_values(array_map(fn (int $number): QuestionDraftData => new QuestionDraftData(number: $number, acceptedAnswers: ['TRUE']), $numbers)),
        );
        $completion = fn (string ...$accepted): QuestionGroupDraftData => new QuestionGroupDraftData(
            QuestionType::SentenceCompletion,
            self::TWO_WORDS,
            [new QuestionDraftData(number: 1, acceptedAnswers: array_values($accepted))],
        );
        $draft = fn (string $title, QuestionGroupDraftData ...$groups): \Closure => fn (int $learnerId): ExamDraftData => new ExamDraftData(
            $learnerId,
            $title,
            Module::Academic,
            Skill::Reading,
            $groups === [] ? [] : [new SectionDraftData('Passage 1', 'Text.', array_values($groups))],
        );

        yield 'blank title' => [$draft('   ', $tfng(1)), 'An exam draft needs a title.'];
        yield 'no sections' => [$draft('Test'), 'An exam draft needs at least one section.'];
        yield 'question number zero' => [$draft('Test', $tfng(0)), 'Question numbers must be positive, got 0.'];
        yield 'duplicate number in a group' => [$draft('Test', $tfng(1, 1)), 'Question 1 appears more than once.'];
        yield 'duplicate number across groups' => [$draft('Test', $tfng(1, 2), $tfng(2, 3)), 'Question 2 appears more than once.'];
        yield 'blank accepted answer' => [$draft('Test', $completion('solar panels', ' ')), 'Question 1 has an invalid answer: An accepted answer cannot be blank.'];
        yield 'answer over the word limit' => [$draft('Test', $completion('roof-mounted panels', 'three solar panels')), 'Question 1 has an invalid answer: The accepted answer [three solar panels] is longer than the word limit.'];
    }

    /**
     * @param  \Closure(int): ExamDraftData  $makeDraft
     */
    #[DataProvider('invalidDrafts')]
    public function test_rejects_a_draft_that_cannot_be_stored_and_writes_nothing(\Closure $makeDraft, string $message): void
    {
        Event::fake([ExamDraftCreated::class]);
        $learner = User::factory()->create();

        try {
            $this->createDraft($makeDraft($learner->id));
            $this->fail('The draft should have been rejected.');
        } catch (InvalidExamDraft $exception) {
            $this->assertSame($message, $exception->getMessage());
        }

        $this->assertSame(0, Exam::query()->count());
        $this->assertSame(0, ExamVersion::query()->count());
        Event::assertNotDispatched(ExamDraftCreated::class);
    }

    private function createDraft(ExamDraftData $draft): int
    {
        return $this->app->make(CreatesExamDraft::class)->execute($draft);
    }

    private function loadVersion(int $versionId): ExamVersion
    {
        return ExamVersion::query()->with('sections.groups.questions')->findOrFail($versionId);
    }

    /**
     * A complete Reading test: 3 passages × 2 groups, 40 questions (13 / 13 / 14).
     */
    private function readingTest(int $learnerId): ExamDraftData
    {
        $multipleChoice = array_map(
            fn (int $number): QuestionDraftData => new QuestionDraftData(
                number: $number,
                prompt: 'What does the writer say about the study?',
                options: array_map(fn (string $label): OptionData => new OptionData($label, "Option {$label}"), ['A', 'B', 'C', 'D']),
                acceptedAnswers: ['B'],
            ),
            range(27, 33),
        );

        return $this->draft($learnerId, [
            $this->section([
                $this->group(QuestionType::TrueFalseNotGiven, self::TFNG, $this->trueFalseQuestions(1, 7)),
                $this->group(QuestionType::SentenceCompletion, self::TWO_WORDS, array_map(
                    fn (int $number): QuestionDraftData => new QuestionDraftData(number: $number, prompt: 'The roof is covered with ____.', acceptedAnswers: ['solar panels', 'solar cells']),
                    range(8, 13),
                )),
            ], 'Passage 1', 'Text of passage 1.'),
            $this->section([
                new QuestionGroupDraftData(
                    QuestionType::MatchingHeadings,
                    'Choose the correct heading for each paragraph from the list of headings below.',
                    array_map(fn (int $number): QuestionDraftData => new QuestionDraftData(number: $number, prompt: 'Paragraph '.chr(51 + $number), acceptedAnswers: ['ii']), range(14, 19)),
                    [new OptionData('i', 'Early experiments'), new OptionData('ii', 'A change of direction')],
                ),
                $this->group(QuestionType::SummaryCompletion, self::ONE_WORD_AND_OR_A_NUMBER, array_map(
                    fn (int $number): QuestionDraftData => new QuestionDraftData(number: $number, prompt: 'Age of the oldest tree: ____', acceptedAnswers: ['1,500 years', '1500 years']),
                    range(20, 26),
                )),
            ], 'Passage 2', 'Text of passage 2.'),
            $this->section([
                $this->group(QuestionType::MultipleChoice, 'Choose the correct letter, A, B, C or D.', $multipleChoice),
                $this->group(QuestionType::YesNoNotGiven, 'Do the following statements agree with the claims of the writer? Write YES, NO or NOT GIVEN.', array_map(
                    fn (int $number): QuestionDraftData => new QuestionDraftData(number: $number, prompt: 'The writer agrees.', acceptedAnswers: ['NOT GIVEN']),
                    range(34, 40),
                )),
            ], 'Passage 3', 'Text of passage 3.'),
        ]);
    }

    /**
     * @param  list<SectionDraftData>  $sections
     */
    private function draft(int $learnerId, array $sections): ExamDraftData
    {
        return new ExamDraftData($learnerId, 'Cambridge 18 – Test 1 – Reading', Module::Academic, Skill::Reading, $sections);
    }

    /**
     * @param  list<QuestionGroupDraftData>  $groups
     */
    private function section(array $groups, string $title = 'Passage 1', string $passage = 'Text.'): SectionDraftData
    {
        return new SectionDraftData($title, $passage, $groups);
    }

    /**
     * @param  list<QuestionDraftData>  $questions
     */
    private function group(QuestionType $type, string $instruction, array $questions): QuestionGroupDraftData
    {
        return new QuestionGroupDraftData($type, $instruction, $questions);
    }

    /**
     * @return list<QuestionDraftData>
     */
    private function trueFalseQuestions(int $from, int $to): array
    {
        return array_map(
            fn (int $number): QuestionDraftData => new QuestionDraftData(number: $number, prompt: "Statement {$number}.", acceptedAnswers: ['TRUE']),
            range($from, $to),
        );
    }
}
