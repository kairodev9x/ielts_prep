<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * The draft cannot be stored as it is. Public so callers such as Import can report it.
 */
final class InvalidExamDraft extends DomainException
{
    public static function blankTitle(): self
    {
        return new self('An exam draft needs a title.');
    }

    public static function noSections(): self
    {
        return new self('An exam draft needs at least one section.');
    }

    public static function invalidQuestionNumber(int $number): self
    {
        return new self("Question numbers must be positive, got {$number}.");
    }

    public static function duplicateQuestionNumber(int $number): self
    {
        return new self("Question {$number} appears more than once.");
    }

    public static function invalidAnswer(int $number, string $reason): self
    {
        return new self("Question {$number} has an invalid answer: {$reason}");
    }
}
