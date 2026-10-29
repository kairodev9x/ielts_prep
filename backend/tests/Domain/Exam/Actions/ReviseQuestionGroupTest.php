<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use Domain\Exam\Actions\ReviseQuestionGroup;
use Domain\Exam\Contracts\Data\OptionData;
use Domain\Exam\Data\ReviseQuestionGroupData;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Exceptions\InvalidAnswerKey;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\ValueObjects\AnswerKey;
use Domain\Shared\ValueObjects\WordLimit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReviseQuestionGroupTest extends TestCase
{
    use RefreshDatabase;

    private const string ONE_WORD_ONLY = 'Complete the sentences below. Choose ONE WORD ONLY from the passage for each answer.';

    public function test_revises_type_instruction_and_options(): void
    {
        $group = $this->groupOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::MatchingHeadings);
        $options = [new OptionData('i', 'Early experiments'), new OptionData('ii', 'A change of direction')];

        $this->revise($group, QuestionType::MatchingInformation, 'Which paragraph contains the following information?', $options);

        $stored = QuestionGroup::query()->findOrFail($group->id);
        $this->assertSame(QuestionType::MatchingInformation, $stored->question_type);
        $this->assertSame('Which paragraph contains the following information?', $stored->instruction);
        $this->assertSame(['i', 'ii'], array_column($stored->options ?? [], 'label'));
    }

    public function test_applies_the_new_word_limit_to_every_answer_of_the_group(): void
    {
        $group = $this->groupOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::SentenceCompletion);

        $this->revise($group, QuestionType::SentenceCompletion, 'Write ONE WORD AND/OR A NUMBER for each answer.', null);

        foreach ($this->questionsOf($group) as $question) {
            $this->assertEquals(new WordLimit(1, true), $question->answer_key?->wordLimit, "Question {$question->number}");
        }
    }

    public function test_an_instruction_without_a_limit_removes_it(): void
    {
        $group = $this->groupOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::SentenceCompletion);

        $this->revise($group, QuestionType::ShortAnswer, 'Answer the questions below using words from the passage.', null);

        foreach ($this->questionsOf($group) as $question) {
            $this->assertNotNull($question->answer_key);
            $this->assertNull($question->answer_key->wordLimit);
        }
    }

    public function test_questions_without_an_answer_stay_without_one(): void
    {
        $group = $this->groupOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::SentenceCompletion);
        $unanswered = $this->questionsOf($group)->firstOrFail();
        $unanswered->answer_key = null;
        $unanswered->save();

        $this->revise($group, QuestionType::SentenceCompletion, self::ONE_WORD_ONLY, null);

        $this->assertNull(Question::query()->findOrFail($unanswered->id)->answer_key);
    }

    public function test_refuses_a_word_limit_shorter_than_existing_answers_and_saves_nothing(): void
    {
        // "NO MORE THAN TWO WORDS"; give two questions two-word answers.
        $group = $this->groupOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::SentenceCompletion);
        $questions = $this->questionsOf($group);
        $second = self::at($questions, 1);
        $fourth = self::at($questions, 3);
        foreach ([$second, $fourth] as $question) {
            $question->answer_key = new AnswerKey(['solar panels'], new WordLimit(2, false));
            $question->save();
        }

        try {
            $this->revise($group, QuestionType::SummaryCompletion, self::ONE_WORD_ONLY, null);
            $this->fail('The shorter limit should be refused.');
        } catch (InvalidAnswerKey $exception) {
            $this->assertSame([$second->number, $fourth->number], $exception->questionNumbers);
            $this->assertSame(
                "The new word limit is shorter than the answers of questions {$second->number}, {$fourth->number}.",
                $exception->getMessage(),
            );
        }

        $stored = QuestionGroup::query()->findOrFail($group->id);
        $this->assertSame(QuestionType::SentenceCompletion, $stored->question_type);
        $this->assertSame($group->instruction, $stored->instruction);
        foreach ($this->questionsOf($group) as $question) {
            $this->assertEquals(new WordLimit(2, false), $question->answer_key?->wordLimit);
        }
    }

    public function test_cannot_revise_another_learners_group(): void
    {
        $group = $this->groupOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::SentenceCompletion);
        $other = ExamVersion::factory()->create();

        $this->expectException(ModelNotFoundException::class);

        app(ReviseQuestionGroup::class)->execute(
            new ReviseQuestionGroupData($other->learner_id, $group->id, QuestionType::SentenceCompletion, self::ONE_WORD_ONLY, null),
        );
    }

    public function test_cannot_revise_a_group_of_a_published_version(): void
    {
        $group = $this->groupOfType(ExamVersion::factory()->withReadingTest()->published()->create(), QuestionType::SentenceCompletion);

        try {
            $this->revise($group, QuestionType::SentenceCompletion, self::ONE_WORD_ONLY, null);
            $this->fail('A published version should not change.');
        } catch (ExamVersionAlreadyPublished) {
            $this->assertSame($group->instruction, QuestionGroup::query()->findOrFail($group->id)->instruction);
        }
    }

    /**
     * @param  list<OptionData>|null  $options
     */
    private function revise(QuestionGroup $group, QuestionType $type, string $instruction, ?array $options): QuestionGroup
    {
        return app(ReviseQuestionGroup::class)->execute(
            new ReviseQuestionGroupData($group->learner_id, $group->id, $type, $instruction, $options),
        );
    }

    private function groupOfType(ExamVersion $version, QuestionType $type): QuestionGroup
    {
        return QuestionGroup::query()
            ->whereIn('section_id', $version->sections()->select('id'))
            ->where('question_type', $type)
            ->firstOrFail();
    }

    /**
     * @return Collection<int, Question>
     */
    private function questionsOf(QuestionGroup $group): Collection
    {
        return $group->questions()->get();
    }
}
