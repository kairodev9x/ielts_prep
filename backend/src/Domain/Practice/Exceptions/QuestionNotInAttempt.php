<?php

declare(strict_types=1);

namespace Domain\Practice\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * The question is not part of the attempt's version, or not of the section practised.
 */
final class QuestionNotInAttempt extends DomainException
{
    public static function forQuestion(int $questionId, int $attemptId): self
    {
        return new self("Question [{$questionId}] is not part of attempt [{$attemptId}].");
    }
}
