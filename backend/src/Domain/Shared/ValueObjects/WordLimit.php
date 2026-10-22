<?php

declare(strict_types=1);

namespace Domain\Shared\ValueObjects;

use InvalidArgumentException;
use JsonSerializable;

/**
 * How long an answer may be, as the instruction states it: "ONE WORD ONLY",
 * "NO MORE THAN TWO WORDS AND/OR A NUMBER", "A NUMBER".
 *
 * Words are separated by whitespace, so a hyphenated word ("well-known") is one word.
 * When the limit allows a number, one number ("1,500", "3.5", "20th", "25%") comes on
 * top of the words; otherwise a number counts as a word.
 */
final readonly class WordLimit implements JsonSerializable
{
    private const array COUNTS = ['one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5];

    private const string WORDS_PATTERN = '/\b(one|two|three|four|five|\d)\s+words?\b/i';

    private const string NUMBER_PATTERN = '/\b(?:a|one)\s+number\b/i';

    private const string NUMBER_TOKEN_PATTERN = '/^[$£€]?\d+(?:[.,:\/]\d+)*(?:%|st|nd|rd|th|s)?$/iu';

    public function __construct(
        public int $maxWords,
        public bool $allowsNumber,
    ) {
        if ($maxWords < 0) {
            throw new InvalidArgumentException("A word limit cannot be negative, got {$maxWords}.");
        }

        if ($maxWords === 0 && ! $allowsNumber) {
            throw new InvalidArgumentException('A word limit must allow at least one word or a number.');
        }
    }

    /**
     * Reads the limit from a group instruction; null when the instruction sets none
     * (e.g. "Write TRUE, FALSE or NOT GIVEN", "Choose the correct letter").
     */
    public static function fromInstruction(string $instruction): ?self
    {
        $allowsNumber = preg_match(self::NUMBER_PATTERN, $instruction) === 1;

        if (preg_match(self::WORDS_PATTERN, $instruction, $match) !== 1) {
            return $allowsNumber ? new self(0, true) : null;
        }

        $count = strtolower($match[1]);

        return new self(self::COUNTS[$count] ?? (int) $count, $allowsNumber);
    }

    /**
     * @param  array<mixed>  $data  as produced by toArray()
     */
    public static function fromArray(array $data): self
    {
        $maxWords = $data['max_words'] ?? null;
        $allowsNumber = $data['allows_number'] ?? null;

        if (! is_int($maxWords) || ! is_bool($allowsNumber)) {
            throw new InvalidArgumentException('A word limit needs an integer max_words and a boolean allows_number.');
        }

        return new self($maxWords, $allowsNumber);
    }

    /**
     * Whether the answer is within the limit; an empty answer always is.
     */
    public function fits(string $answer): bool
    {
        $tokens = preg_split('/\s+/u', trim($answer), flags: PREG_SPLIT_NO_EMPTY);
        if ($tokens === false) {
            throw new InvalidArgumentException('An answer must be valid UTF-8.');
        }

        $hasNumber = preg_grep(self::NUMBER_TOKEN_PATTERN, $tokens) !== [];
        $words = count($tokens) - ($this->allowsNumber && $hasNumber ? 1 : 0);

        return $words <= $this->maxWords;
    }

    public function equals(self $other): bool
    {
        return $this->maxWords === $other->maxWords && $this->allowsNumber === $other->allowsNumber;
    }

    /**
     * @return array{max_words: int, allows_number: bool}
     */
    public function toArray(): array
    {
        return ['max_words' => $this->maxWords, 'allows_number' => $this->allowsNumber];
    }

    /**
     * @return array{max_words: int, allows_number: bool}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
