<?php

declare(strict_types=1);

namespace Domain\Assessment\Exceptions;

use Domain\Shared\Exceptions\DomainException;

final class InvalidEssay extends DomainException
{
    public static function blankPrompt(): self
    {
        return new self('An essay needs the question it answers.');
    }

    public static function blankEssay(): self
    {
        return new self('The essay is empty.');
    }
}
