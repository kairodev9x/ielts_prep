<?php

declare(strict_types=1);

namespace Domain\Exam\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * A published version is frozen (ADR-0003); changes go into a new version.
 */
final class ExamVersionAlreadyPublished extends DomainException
{
    public static function forVersion(int $examVersionId): self
    {
        return new self("Exam version [{$examVersionId}] is already published.");
    }
}
