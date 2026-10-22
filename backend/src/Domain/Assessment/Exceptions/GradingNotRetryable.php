<?php

declare(strict_types=1);

namespace Domain\Assessment\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * Only an essay whose grading failed can be graded again (SPEC US-40 AC4).
 */
final class GradingNotRetryable extends DomainException
{
    public static function forSubmission(int $submissionId): self
    {
        return new self("Writing submission [{$submissionId}] has not failed, so it cannot be graded again.");
    }
}
