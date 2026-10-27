<?php

declare(strict_types=1);

namespace Tests\Domain\Practice\Scoring;

use Domain\Exam\Contracts\Data\QuestionGroupSnapshot;
use Domain\Exam\Contracts\Data\QuestionSnapshot;
use Domain\Practice\Scoring\AcceptedAnswerPolicy;
use Domain\Practice\Scoring\AnyOrderLettersPolicy;
use Domain\Practice\Scoring\ScoringPolicyResolver;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\ValueObjects\AnswerKey;
use Domain\Shared\ValueObjects\WordLimit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// ADR-0005: matching ignores only case and extra spaces; "Choose TWO" letters count in either order.
final class ScoringPolicyTest extends TestCase
{
    /**
     * @return iterable<string, array{QuestionType, list<string>, WordLimit|null, string, bool}>
     */
    public static function answers(): iterable
    {
        // TRUE / FALSE / NOT GIVEN
        yield 'TFNG right' => [QuestionType::TrueFalseNotGiven, ['FALSE'], null, 'FALSE', true];
        yield 'TFNG any case' => [QuestionType::TrueFalseNotGiven, ['NOT GIVEN'], null, ' not  given ', true];
        yield 'TFNG wrong' => [QuestionType::TrueFalseNotGiven, ['FALSE'], null, 'TRUE', false];
        yield 'TFNG abbreviation' => [QuestionType::TrueFalseNotGiven, ['NOT GIVEN'], null, 'NG', false];

        // YES / NO / NOT GIVEN
        yield 'YNNG right' => [QuestionType::YesNoNotGiven, ['YES'], null, 'yes', true];
        yield 'YNNG answered with TRUE' => [QuestionType::YesNoNotGiven, ['YES'], null, 'TRUE', false];

        // Option labels
        yield 'MC right' => [QuestionType::MultipleChoice, ['C'], null, 'c', true];
        yield 'MC wrong' => [QuestionType::MultipleChoice, ['C'], null, 'B', false];
        yield 'MC multi, one letter' => [QuestionType::MultipleChoiceMulti, ['B'], null, 'b', true];
        yield 'MC multi, two letters in one answer' => [QuestionType::MultipleChoiceMulti, ['B'], null, 'B D', false];
        yield 'headings right' => [QuestionType::MatchingHeadings, ['iv'], null, 'IV', true];
        yield 'headings close numeral' => [QuestionType::MatchingHeadings, ['iv'], null, 'vi', false];
        yield 'matching information' => [QuestionType::MatchingInformation, ['E'], null, 'E', true];
        yield 'matching features' => [QuestionType::MatchingFeatures, ['B'], null, 'A', false];
        yield 'sentence endings' => [QuestionType::MatchingSentenceEndings, ['F'], null, 'f', true];
        yield 'summary from list' => [QuestionType::SummaryCompletionFromList, ['H'], null, 'H', true];

        // Typed answers
        $twoWords = new WordLimit(maxWords: 2, allowsNumber: false);
        $oneWordAndNumber = new WordLimit(maxWords: 1, allowsNumber: true);
        yield 'completion right' => [QuestionType::SentenceCompletion, ['sea sand'], $twoWords, 'Sea  Sand', true];
        yield 'completion misspelt' => [QuestionType::SentenceCompletion, ['sea sand'], $twoWords, 'sea sands', false];
        yield 'completion with extra words' => [QuestionType::SentenceCompletion, ['sand'], $twoWords, 'fine sand', false];
        yield 'completion alternative' => [QuestionType::SummaryCompletion, ['ten', '10'], $oneWordAndNumber, '10', true];
        yield 'completion number format must match' => [QuestionType::SummaryCompletion, ['1,500'], $oneWordAndNumber, '1500', false];
        yield 'diagram label' => [QuestionType::DiagramLabelCompletion, ['valve'], new WordLimit(1, false), 'valve', true];
        yield 'short answer without a limit' => [QuestionType::ShortAnswer, ['the mayor'], null, 'The Mayor', true];
        yield 'short answer hyphen must match' => [QuestionType::ShortAnswer, ['well-known'], null, 'well known', false];
    }

    /**
     * @param  list<string>  $accepted
     */
    #[DataProvider('answers')]
    public function test_marks_each_question_type(QuestionType $type, array $accepted, ?WordLimit $wordLimit, string $answer, bool $correct): void
    {
        $group = $this->group($type, [1 => new AnswerKey($accepted, $wordLimit)]);

        $this->assertSame([1 => $correct], (new ScoringPolicyResolver)->for($type)->score($group, [1 => $answer]));
    }

    public function test_an_unanswered_question_is_wrong(): void
    {
        $group = $this->group(QuestionType::TrueFalseNotGiven, [1 => new AnswerKey(['TRUE']), 2 => new AnswerKey(['FALSE'])]);

        $this->assertSame([1 => false, 2 => true], (new AcceptedAnswerPolicy)->score($group, [2 => 'FALSE']));
    }

    /**
     * Key printed as "14–15 IN EITHER ORDER B, D", stored as B on 14 and D on 15.
     *
     * @return iterable<string, array{array<int, string>, array<int, bool>}>
     */
    public static function chooseTwoAnswers(): iterable
    {
        yield 'same order as the key' => [[14 => 'B', 15 => 'D'], [14 => true, 15 => true]];
        yield 'other order' => [[14 => 'D', 15 => 'b'], [14 => true, 15 => true]];
        yield 'one right letter' => [[14 => 'A', 15 => 'B'], [14 => false, 15 => true]];
        yield 'the same right letter twice' => [[14 => 'B', 15 => ' b '], [14 => true, 15 => false]];
        yield 'one left blank' => [[15 => 'B'], [14 => false, 15 => true]];
        yield 'no right letter' => [[14 => 'A', 15 => 'C'], [14 => false, 15 => false]];
    }

    /**
     * @param  array<int, string>  $answers
     * @param  array<int, bool>  $marks
     */
    #[DataProvider('chooseTwoAnswers')]
    public function test_choose_two_letters_count_in_either_order(array $answers, array $marks): void
    {
        $group = $this->group(QuestionType::MultipleChoiceMulti, [14 => new AnswerKey(['B']), 15 => new AnswerKey(['D'])]);

        $this->assertSame($marks, (new ScoringPolicyResolver)->for(QuestionType::MultipleChoiceMulti)->score($group, $answers));
    }

    public function test_choose_two_stored_with_both_letters_on_each_question_still_counts_a_letter_once(): void
    {
        $either = new AnswerKey(['B', 'D']);
        $group = $this->group(QuestionType::MultipleChoiceMulti, [14 => $either, 15 => $either]);

        $this->assertSame([14 => true, 15 => false], (new AnyOrderLettersPolicy)->score($group, [14 => 'B', 15 => 'B']));
        $this->assertSame([14 => true, 15 => true], (new AnyOrderLettersPolicy)->score($group, [14 => 'D', 15 => 'B']));
    }

    public function test_every_question_type_has_a_policy(): void
    {
        $resolver = new ScoringPolicyResolver;

        foreach (QuestionType::cases() as $type) {
            $this->assertInstanceOf(
                $type === QuestionType::MultipleChoiceMulti ? AnyOrderLettersPolicy::class : AcceptedAnswerPolicy::class,
                $resolver->for($type),
            );
        }
    }

    /**
     * @param  array<int, AnswerKey>  $keys  by question id, which is also the question number
     */
    private function group(QuestionType $type, array $keys): QuestionGroupSnapshot
    {
        $questions = [];
        foreach ($keys as $id => $answerKey) {
            $questions[] = new QuestionSnapshot(id: $id, number: $id, questionType: $type, prompt: null, options: null, answerKey: $answerKey);
        }

        return new QuestionGroupSnapshot(id: 1, position: 1, questionType: $type, instruction: 'Instruction.', options: null, questions: $questions);
    }
}
