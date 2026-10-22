<?php

declare(strict_types=1);

namespace Domain\Import\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * Only a failed import can be retried (SPEC US-11 AC3).
 */
final class ImportNotRetryable extends DomainException
{
    public static function forImport(int $importJobId): self
    {
        return new self("Import [{$importJobId}] has not failed, so it cannot be retried.");
    }
}
