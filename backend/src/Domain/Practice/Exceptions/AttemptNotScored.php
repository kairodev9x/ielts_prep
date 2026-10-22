<?php

declare(strict_types=1);

namespace Domain\Practice\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * Results, with the accepted answers, exist only once the attempt is scored.
 */
final class AttemptNotScored extends DomainException
{
    public static function forAttempt(int $attemptId): self
    {
        return new self("Attempt [{$attemptId}] has not been scored yet.");
    }
}
