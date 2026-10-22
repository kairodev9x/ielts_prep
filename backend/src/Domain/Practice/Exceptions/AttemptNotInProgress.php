<?php

declare(strict_types=1);

namespace Domain\Practice\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * A submitted attempt is frozen: no more answers (ADR-0007).
 */
final class AttemptNotInProgress extends DomainException
{
    public static function forAttempt(int $attemptId): self
    {
        return new self("Attempt [{$attemptId}] has been submitted.");
    }
}
