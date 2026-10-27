<?php

declare(strict_types=1);

namespace Tests\Domain\Shared\ValueObjects;

use Domain\Shared\ValueObjects\AnswerKey;
use Domain\Shared\ValueObjects\WordLimit;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AnswerKeyTest extends TestCase
{
    /**
     * @return iterable<string, array{list<string>, string, bool}>
     */
    public static function answers(): iterable
    {
        yield 'exact' => [['solar panels'], 'solar panels', true];
        yield 'different case' => [['Solar panels'], 'SOLAR PANELS', true];
        yield 'surrounding whitespace' => [['solar panels'], "  solar panels\t", true];
        yield 'repeated spaces' => [['solar panels'], 'solar    panels', true];
        yield 'different word' => [['solar panels'], 'solar panel', false];
        yield 'empty' => [['solar panels'], '', false];
        yield 'blank' => [['solar panels'], '   ', false];

        yield 'first of several accepted' => [['car', 'automobile'], 'Car', true];
        yield 'second of several accepted' => [['car', 'automobile'], 'automobile', true];
        yield 'none of several accepted' => [['car', 'automobile'], 'vehicle', false];

        yield 'hyphenated' => [['well-known'], 'Well-Known', true];
        yield 'hyphen is not a space' => [['well-known'], 'well known', false];

        yield 'number' => [['1990'], '1990', true];
        yield 'number with a unit' => [['3.5 metres'], '3.5 Metres', true];
        yield 'number formats listed separately' => [['1,500', '1500'], '1500', true];
        yield 'unlisted number format' => [['1,500'], '1500', false];

        yield 'not given' => [['NOT GIVEN'], 'not  given', true];
        yield 'not given abbreviated' => [['NOT GIVEN'], 'NG', false];
        yield 'letter' => [['C'], 'c', true];
        yield 'roman numeral' => [['iv'], 'IV', true];
    }

    /**
     * @param  list<string>  $accepted
     */
    #[DataProvider('answers')]
    public function test_matches_answers_ignoring_case_and_whitespace(array $accepted, string $answer, bool $accepts): void
    {
        $this->assertSame($accepts, (new AnswerKey($accepted))->accepts($answer));
    }

    public function test_matches_within_one_word_and_or_a_number(): void
    {
        $key = new AnswerKey(['15 March', 'March 15'], new WordLimit(1, true));

        $this->assertTrue($key->accepts('15 march'));
        $this->assertTrue($key->accepts('MARCH 15'));
        $this->assertFalse($key->accepts('15th March'));
    }

    public function test_keeps_accepted_answers_as_written_but_tidied(): void
    {
        $key = new AnswerKey(['  Solar   panels ', 'PV cells']);

        $this->assertSame(['Solar panels', 'PV cells'], $key->accepted);
    }

    public function test_rejects_an_empty_list(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AnswerKey([]);
    }

    public function test_rejects_a_blank_accepted_answer(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AnswerKey(['car', '  ']);
    }

    public function test_rejects_an_accepted_answer_longer_than_the_word_limit(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('[solar panels]');

        new AnswerKey(['panels', 'solar panels'], new WordLimit(1, false));
    }

    public function test_accepts_a_number_on_top_of_the_words_when_the_limit_allows_it(): void
    {
        $key = new AnswerKey(['1,000 years'], new WordLimit(1, true));

        $this->assertTrue($key->accepts('1,000 Years'));
    }

    public function test_round_trips_through_an_array(): void
    {
        $withLimit = new AnswerKey(['15 March', 'March 15'], new WordLimit(1, true));
        $withoutLimit = new AnswerKey(['TRUE']);

        $this->assertSame(
            ['accepted' => ['15 March', 'March 15'], 'word_limit' => ['max_words' => 1, 'allows_number' => true]],
            $withLimit->toArray(),
        );
        $this->assertSame(['accepted' => ['TRUE'], 'word_limit' => null], $withoutLimit->toArray());
        $this->assertTrue(AnswerKey::fromArray($withLimit->toArray())->equals($withLimit));
        $this->assertTrue(AnswerKey::fromArray($withoutLimit->toArray())->equals($withoutLimit));
    }

    public function test_reads_an_array_without_a_word_limit_key(): void
    {
        $this->assertTrue(AnswerKey::fromArray(['accepted' => ['TRUE']])->equals(new AnswerKey(['TRUE'])));
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function malformedArrays(): iterable
    {
        yield 'no accepted answers' => [['word_limit' => null]];
        yield 'accepted is a string' => [['accepted' => 'TRUE']];
        yield 'accepted is not a list' => [['accepted' => ['a' => 'TRUE']]];
        yield 'accepted answer is not a string' => [['accepted' => [1990]]];
        yield 'word limit is a string' => [['accepted' => ['TRUE'], 'word_limit' => 'ONE WORD ONLY']];
        yield 'malformed word limit' => [['accepted' => ['TRUE'], 'word_limit' => ['max_words' => 1]]];
    }

    /**
     * @param  array<mixed>  $data
     */
    #[DataProvider('malformedArrays')]
    public function test_rejects_a_malformed_array(array $data): void
    {
        $this->expectException(InvalidArgumentException::class);

        AnswerKey::fromArray($data);
    }

    public function test_keys_are_equal_when_answers_and_limit_match(): void
    {
        $key = new AnswerKey(['car', 'automobile'], new WordLimit(1, false));

        $this->assertTrue($key->equals(new AnswerKey(['car', 'automobile'], new WordLimit(1, false))));
        $this->assertFalse($key->equals(new AnswerKey(['automobile', 'car'], new WordLimit(1, false))));
        $this->assertFalse($key->equals(new AnswerKey(['car', 'automobile'], new WordLimit(2, false))));
        $this->assertFalse($key->equals(new AnswerKey(['car', 'automobile'])));
        $this->assertFalse((new AnswerKey(['car', 'automobile']))->equals($key));
    }

    public function test_two_answers_are_the_same_ignoring_case_and_spaces_only(): void
    {
        $this->assertTrue(AnswerKey::same(' Ozone  layer', 'ozone LAYER '));
        $this->assertFalse(AnswerKey::same('well-known', 'well known'));
    }
}
