<?php

declare(strict_types=1);

namespace Tests\Domain\Practice\Scoring;

use Domain\Exam\Contracts\Data\QuestionSnapshot;
use Domain\Practice\Scoring\AcceptedAnswerPolicy;
use Domain\Practice\Scoring\ScoringPolicyResolver;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\ValueObjects\AnswerKey;
use Domain\Shared\ValueObjects\WordLimit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// ADR-0005: one policy per kind of question, matching ignores only case and extra spaces.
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
        yield 'MC multi, either of two letters' => [QuestionType::MultipleChoiceMulti, ['B', 'D'], null, 'D', true];
        yield 'MC multi, two letters in one answer' => [QuestionType::MultipleChoiceMulti, ['B', 'D'], null, 'B D', false];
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
        $question = new QuestionSnapshot(
            id: 1,
            number: 1,
            questionType: $type,
            prompt: null,
            options: null,
            answerKey: new AnswerKey($accepted, $wordLimit),
        );

        $this->assertSame($correct, (new ScoringPolicyResolver)->for($type)->score($question, $answer));
    }

    public function test_every_question_type_has_a_policy(): void
    {
        $resolver = new ScoringPolicyResolver;

        foreach (QuestionType::cases() as $type) {
            $this->assertInstanceOf(AcceptedAnswerPolicy::class, $resolver->for($type));
        }
    }
}
