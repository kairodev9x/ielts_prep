<?php

declare(strict_types=1);

namespace Domain\Import\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * Pages of the PDF the learner picked, first to last inclusive, numbered from 1 (ADR-0012).
 */
final readonly class PageRange implements Stringable
{
    public function __construct(
        public int $from,
        public int $to,
    ) {
        if ($from < 1) {
            throw new InvalidArgumentException("Pages are numbered from 1, got {$from}.");
        }

        if ($to < $from) {
            throw new InvalidArgumentException("A page range cannot end ({$to}) before it starts ({$from}).");
        }
    }

    public function pageCount(): int
    {
        return $this->to - $this->from + 1;
    }

    public function overlaps(self $other): bool
    {
        return $this->from <= $other->to && $other->from <= $this->to;
    }

    public function fitsWithin(int $pageCount): bool
    {
        return $this->to <= $pageCount;
    }

    public function equals(self $other): bool
    {
        return $this->from === $other->from && $this->to === $other->to;
    }

    public function __toString(): string
    {
        return $this->from === $this->to ? (string) $this->from : "{$this->from}–{$this->to}";
    }
}
