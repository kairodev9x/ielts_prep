<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use Domain\Exam\Actions\ReviseQuestion;
use Domain\Exam\Contracts\Data\OptionData;
use Domain\Exam\Data\ReviseQuestionData;
use Domain\Exam\Events\QuestionRevised;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Exceptions\InvalidAnswerKey;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\ValueObjects\WordLimit;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

final class ReviseQuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_revises_prompt_options_and_answers(): void
    {
        $question = $this->questionOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::MultipleChoice);
        $options = [new OptionData('A', 'In 1850'), new OptionData('B', 'In 1900'), new OptionData('C', 'In 1950'), new OptionData('D', 'Never')];

        $this->revise($question, 'When was the first factory built?', $options, ['B']);

        $stored = Question::query()->findOrFail($question->id);
        $this->assertSame('When was the first factory built?', $stored->prompt);
        $this->assertSame(['A', 'B', 'C', 'D'], array_column($stored->options ?? [], 'label'));
        $this->assertSame(['B'], $stored->answer_key?->accepted);
    }

    public function test_answers_take_the_word_limit_of_the_group(): void
    {
        // Sentence completion: "NO MORE THAN TWO WORDS".
        $question = $this->questionOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::SentenceCompletion);

        $this->revise($question, 'The roof is covered with ____.', null, ['solar panels', 'Solar cells']);

        $answerKey = Question::query()->findOrFail($question->id)->answer_key;
        $this->assertNotNull($answerKey);
        $this->assertSame(['solar panels', 'Solar cells'], $answerKey->accepted);
        $this->assertEquals(new WordLimit(2, false), $answerKey->wordLimit);
    }

    public function test_no_answers_clears_the_answer_key(): void
    {
        $question = $this->questionOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::TrueFalseNotGiven);

        $this->revise($question, $question->prompt, null, []);

        $this->assertNull(Question::query()->findOrFail($question->id)->answer_key);
    }

    public function test_rejects_an_answer_longer_than_the_word_limit(): void
    {
        $question = $this->questionOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::SentenceCompletion);

        try {
            $this->revise($question, 'Changed', null, ['solar panels', 'three solar panels']);
            $this->fail('The answer should be rejected.');
        } catch (InvalidAnswerKey $exception) {
            $this->assertSame([$question->number], $exception->questionNumbers);
            $this->assertSame(
                "Question {$question->number} has an invalid answer: The accepted answer [three solar panels] is longer than the word limit.",
                $exception->getMessage(),
            );
        }

        $this->assertUnchanged($question);
    }

    public function test_rejects_a_blank_answer(): void
    {
        $question = $this->questionOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::TrueFalseNotGiven);

        $this->expectException(InvalidAnswerKey::class);

        $this->revise($question, $question->prompt, null, ['TRUE', '  ']);
    }

    public function test_announces_the_revision(): void
    {
        Event::fake([QuestionRevised::class]);
        $version = ExamVersion::factory()->withReadingTest()->create();
        $question = $this->questionOfType($version, QuestionType::TrueFalseNotGiven);

        $this->revise($question, 'Changed', null, ['FALSE']);

        Event::assertDispatched(
            QuestionRevised::class,
            fn (QuestionRevised $event): bool => $event->learnerId === $version->learner_id
                && $event->examVersionId === $version->id
                && $event->questionId === $question->id,
        );
    }

    public function test_cannot_revise_another_learners_question(): void
    {
        $question = $this->questionOfType(ExamVersion::factory()->withReadingTest()->create(), QuestionType::TrueFalseNotGiven);
        $other = ExamVersion::factory()->create();

        try {
            app(ReviseQuestion::class)->execute(new ReviseQuestionData($other->learner_id, $question->id, 'Changed', null, ['FALSE']));
            $this->fail('Another learner should not find the question.');
        } catch (ModelNotFoundException) {
            $this->assertUnchanged($question);
        }
    }

    public function test_cannot_revise_a_question_of_a_published_version(): void
    {
        Event::fake([QuestionRevised::class]);
        $question = $this->questionOfType(ExamVersion::factory()->withReadingTest()->published()->create(), QuestionType::TrueFalseNotGiven);

        try {
            $this->revise($question, 'Changed', null, ['FALSE']);
            $this->fail('A published version should not change.');
        } catch (ExamVersionAlreadyPublished) {
            $this->assertUnchanged($question);
        }

        Event::assertNotDispatched(QuestionRevised::class);
    }

    /**
     * @param  list<OptionData>|null  $options
     * @param  list<string>  $acceptedAnswers
     */
    private function revise(Question $question, ?string $prompt, ?array $options, array $acceptedAnswers): Question
    {
        return app(ReviseQuestion::class)->execute(
            new ReviseQuestionData($question->learner_id, $question->id, $prompt, $options, $acceptedAnswers),
        );
    }

    private function questionOfType(ExamVersion $version, QuestionType $type): Question
    {
        return QuestionGroup::query()
            ->whereIn('section_id', $version->sections()->select('id'))
            ->where('question_type', $type)
            ->firstOrFail()
            ->questions()
            ->firstOrFail();
    }

    private function assertUnchanged(Question $question): void
    {
        $stored = Question::query()->findOrFail($question->id);
        $this->assertSame($question->prompt, $stored->prompt);
        $this->assertSame($question->answer_key?->toArray(), $stored->answer_key?->toArray());
    }
}
