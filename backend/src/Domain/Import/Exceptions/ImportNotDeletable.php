<?php

declare(strict_types=1);

namespace Domain\Import\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * Only a failed import can be deleted (SPEC US-11 AC5): a running one is being read, and
 * a succeeded one is where its draft came from.
 */
final class ImportNotDeletable extends DomainException
{
    public static function forImport(int $importJobId): self
    {
        return new self("Import [{$importJobId}] has not failed, so it cannot be deleted.");
    }
}
