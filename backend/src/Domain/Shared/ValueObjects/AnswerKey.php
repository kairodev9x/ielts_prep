<?php

declare(strict_types=1);

namespace Domain\Shared\ValueObjects;

use InvalidArgumentException;
use JsonSerializable;

/**
 * The answers a question accepts (ADR-0005, ADR-0017), with the word limit of its group if any.
 * In Shared so that Exam (checking answers on review) and Practice (scoring) apply one rule.
 *
 * Matching ignores case, surrounding whitespace and repeated spaces; anything else
 * (hyphens, number formats, spelling) must match one of the accepted answers, so
 * variants such as "1,500" and "1500" are listed separately.
 */
final readonly class AnswerKey implements JsonSerializable
{
    /**
     * Accepted answers as written in the key, trimmed and with single spaces.
     *
     * @var non-empty-list<string>
     */
    public array $accepted;

    /**
     * @param  list<string>  $accepted
     */
    public function __construct(
        array $accepted,
        public ?WordLimit $wordLimit = null,
    ) {
        $cleaned = [];

        foreach ($accepted as $answer) {
            $answer = self::collapseWhitespace($answer);

            if ($answer === '') {
                throw new InvalidArgumentException('An accepted answer cannot be blank.');
            }

            if ($wordLimit !== null && ! $wordLimit->fits($answer)) {
                throw new InvalidArgumentException("The accepted answer [{$answer}] is longer than the word limit.");
            }

            $cleaned[] = $answer;
        }

        if ($cleaned === []) {
            throw new InvalidArgumentException('An answer key needs at least one accepted answer.');
        }

        $this->accepted = $cleaned;
    }

    /**
     * @param  array<mixed>  $data  as produced by toArray()
     */
    public static function fromArray(array $data): self
    {
        $accepted = $data['accepted'] ?? null;
        $wordLimit = $data['word_limit'] ?? null;

        if (! is_array($accepted) || ! array_is_list($accepted)) {
            throw new InvalidArgumentException('An answer key needs a list of accepted answers.');
        }

        $answers = [];
        foreach ($accepted as $answer) {
            if (! is_string($answer)) {
                throw new InvalidArgumentException('Accepted answers must be strings.');
            }
            $answers[] = $answer;
        }

        if ($wordLimit !== null && ! is_array($wordLimit)) {
            throw new InvalidArgumentException('The word limit of an answer key must be an object or null.');
        }

        return new self($answers, $wordLimit === null ? null : WordLimit::fromArray($wordLimit));
    }

    /**
     * Whether the learner's answer matches an accepted answer. Every accepted answer
     * fits the word limit, so a match is always within it too.
     */
    public function accepts(string $answer): bool
    {
        $answer = self::normalise($answer);

        foreach ($this->accepted as $accepted) {
            if (self::normalise($accepted) === $answer) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether two answers count as the same under the matching rule above.
     */
    public static function same(string $first, string $second): bool
    {
        return self::normalise($first) === self::normalise($second);
    }

    public function equals(self $other): bool
    {
        $sameLimit = $this->wordLimit === null || $other->wordLimit === null
            ? $this->wordLimit === $other->wordLimit
            : $this->wordLimit->equals($other->wordLimit);

        return $sameLimit && $this->accepted === $other->accepted;
    }

    /**
     * @return array{accepted: non-empty-list<string>, word_limit: array{max_words: int, allows_number: bool}|null}
     */
    public function toArray(): array
    {
        return ['accepted' => $this->accepted, 'word_limit' => $this->wordLimit?->toArray()];
    }

    /**
     * @return array{accepted: non-empty-list<string>, word_limit: array{max_words: int, allows_number: bool}|null}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private static function normalise(string $answer): string
    {
        return mb_strtolower(self::collapseWhitespace($answer));
    }

    private static function collapseWhitespace(string $answer): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', $answer);
        if ($collapsed === null) {
            throw new InvalidArgumentException('An answer must be valid UTF-8.');
        }

        return trim($collapsed);
    }
}
