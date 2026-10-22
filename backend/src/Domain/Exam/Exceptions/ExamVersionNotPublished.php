<?php

declare(strict_types=1);

namespace Domain\Exam\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * Only a published version can be the starting point of a new version; a draft is edited directly.
 */
final class ExamVersionNotPublished extends DomainException
{
    public static function forVersion(int $examVersionId): self
    {
        return new self("Exam version [{$examVersionId}] is not published.");
    }
}
