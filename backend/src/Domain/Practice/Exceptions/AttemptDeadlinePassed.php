<?php

declare(strict_types=1);

namespace Domain\Practice\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * A Test-mode answer sent after the deadline does not count (SPEC US-31 AC3).
 */
final class AttemptDeadlinePassed extends DomainException
{
    public static function forAttempt(int $attemptId): self
    {
        return new self("The deadline of attempt [{$attemptId}] has passed.");
    }
}
