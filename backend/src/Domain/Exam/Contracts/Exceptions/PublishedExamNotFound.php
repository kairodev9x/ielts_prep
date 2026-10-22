<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * No published version with this id belongs to the learner (it may not exist, be
 * someone else's, or still be a draft).
 */
final class PublishedExamNotFound extends DomainException
{
    public static function forVersion(int $examVersionId): self
    {
        return new self("No published exam version [{$examVersionId}] for this learner.");
    }
}
