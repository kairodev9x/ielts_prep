<?php

declare(strict_types=1);

namespace Tests\Domain\Shared\ValueObjects;

use Domain\Shared\ValueObjects\WordLimit;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WordLimitTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int, bool}>
     */
    public static function instructions(): iterable
    {
        yield 'one word only' => ['Choose ONE WORD ONLY from the passage for each answer.', 1, false];
        yield 'no more than two words' => ['Choose NO MORE THAN TWO WORDS from the passage for each answer.', 2, false];
        yield 'one word and/or a number' => ['Write ONE WORD AND/OR A NUMBER for each answer.', 1, true];
        yield 'three words and/or a number' => ['Choose NO MORE THAN THREE WORDS AND/OR A NUMBER from the passage.', 3, true];
        yield 'words or a number' => ['Write NO MORE THAN TWO WORDS OR A NUMBER.', 2, true];
        yield 'a number only' => ['Write A NUMBER for each answer.', 0, true];
        yield 'one number only' => ['Write ONE NUMBER ONLY.', 0, true];
        yield 'lower case' => ['write no more than two words and/or a number', 2, true];
        yield 'digits' => ['Use NO MORE THAN 3 WORDS.', 3, false];
    }

    #[DataProvider('instructions')]
    public function test_reads_the_limit_from_an_instruction(string $instruction, int $maxWords, bool $allowsNumber): void
    {
        $this->assertEquals(new WordLimit($maxWords, $allowsNumber), WordLimit::fromInstruction($instruction));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function instructionsWithoutALimit(): iterable
    {
        yield 'true/false/not given' => ['Do the following statements agree with the information given in the passage? Write TRUE, FALSE or NOT GIVEN.'];
        yield 'multiple choice' => ['Choose the correct letter, A, B, C or D.'];
        yield 'choose two letters' => ['Choose TWO letters, A–E.'];
        yield 'matching headings' => ['Choose the correct heading for each paragraph. Write the correct number, i–viii.'];
    }

    #[DataProvider('instructionsWithoutALimit')]
    public function test_has_no_limit_when_the_instruction_sets_none(string $instruction): void
    {
        $this->assertNull(WordLimit::fromInstruction($instruction));
    }

    /**
     * @return iterable<string, array{WordLimit, string, bool}>
     */
    public static function answers(): iterable
    {
        $oneWord = new WordLimit(1, false);
        $twoWords = new WordLimit(2, false);
        $oneWordAndOrANumber = new WordLimit(1, true);
        $aNumber = new WordLimit(0, true);

        yield 'one word' => [$oneWord, 'river', true];
        yield 'two words over one' => [$oneWord, 'river bank', false];
        yield 'surrounding and repeated spaces' => [$twoWords, '  river   bank  ', true];
        yield 'hyphenated word counts as one' => [$oneWord, 'well-known', true];
        yield 'hyphenated word plus a word' => [$twoWords, 'solar-powered panels', true];
        yield 'three words over two' => [$twoWords, 'three solar panels', false];
        yield 'empty answer' => [$oneWord, '   ', true];

        yield 'number counts as a word without and/or' => [$oneWord, '1990', true];
        yield 'number plus a word over one word' => [$oneWord, '20 panels', false];
        yield 'number plus a word within two words' => [$twoWords, '20 panels', true];

        yield 'and/or: a number alone' => [$oneWordAndOrANumber, '1990', true];
        yield 'and/or: a word alone' => [$oneWordAndOrANumber, 'March', true];
        yield 'and/or: a word and a number' => [$oneWordAndOrANumber, '15 March', true];
        yield 'and/or: decimal with a unit' => [$oneWordAndOrANumber, '3.5 metres', true];
        yield 'and/or: thousands separator' => [$oneWordAndOrANumber, '1,000 years', true];
        yield 'and/or: ordinal' => [$oneWordAndOrANumber, '20th century', true];
        yield 'and/or: percentage' => [$oneWordAndOrANumber, '25% increase', true];
        yield 'and/or: currency' => [$oneWordAndOrANumber, '$300 fine', true];
        yield 'and/or: decade' => [$oneWordAndOrANumber, '1990s', true];
        yield 'and/or: only one number is free' => [$oneWordAndOrANumber, '15 March 2020', false];
        yield 'and/or: two words' => [$oneWordAndOrANumber, 'river bank', false];
        yield 'and/or: hyphenated word is not a number' => [$oneWordAndOrANumber, '20-year-old building', false];

        yield 'a number only: number' => [$aNumber, '1,500', true];
        yield 'a number only: word' => [$aNumber, 'many', false];
        yield 'a number only: number with a word' => [$aNumber, '1500 people', false];
    }

    #[DataProvider('answers')]
    public function test_checks_whether_an_answer_fits(WordLimit $limit, string $answer, bool $fits): void
    {
        $this->assertSame($fits, $limit->fits($answer));
    }

    public function test_rejects_a_negative_limit(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new WordLimit(-1, true);
    }

    public function test_rejects_a_limit_that_allows_nothing(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new WordLimit(0, false);
    }

    public function test_round_trips_through_an_array(): void
    {
        $limit = new WordLimit(3, true);

        $this->assertSame(['max_words' => 3, 'allows_number' => true], $limit->toArray());
        $this->assertTrue(WordLimit::fromArray($limit->toArray())->equals($limit));
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function malformedArrays(): iterable
    {
        yield 'empty' => [[]];
        yield 'max_words as string' => [['max_words' => '2', 'allows_number' => false]];
        yield 'allows_number as int' => [['max_words' => 2, 'allows_number' => 1]];
    }

    /**
     * @param  array<mixed>  $data
     */
    #[DataProvider('malformedArrays')]
    public function test_rejects_a_malformed_array(array $data): void
    {
        $this->expectException(InvalidArgumentException::class);

        WordLimit::fromArray($data);
    }

    public function test_limits_are_equal_when_both_parts_match(): void
    {
        $this->assertTrue((new WordLimit(2, true))->equals(new WordLimit(2, true)));
        $this->assertFalse((new WordLimit(2, true))->equals(new WordLimit(2, false)));
        $this->assertFalse((new WordLimit(2, true))->equals(new WordLimit(3, true)));
    }
}
