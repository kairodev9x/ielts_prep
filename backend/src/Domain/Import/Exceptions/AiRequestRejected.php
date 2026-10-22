<?php

declare(strict_types=1);

namespace Domain\Import\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * The AI service refused the request itself (invalid request, file too large, bad API
 * key). Retrying the same request would fail again, so the import fails.
 */
final class AiRequestRejected extends DomainException
{
    public static function because(string $reason): self
    {
        return new self("The AI service rejected the request: {$reason}");
    }
}
