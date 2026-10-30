<?php

declare(strict_types=1);

namespace Domain\Exam\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/** An exam needs a name to be told apart in the library (SPEC US-21). */
final class InvalidExamTitle extends DomainException
{
    public static function blank(): self
    {
        return new self('The exam title must not be blank.');
    }
}
