<?php

declare(strict_types=1);

namespace Domain\Practice\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * An attempt that does not fit its mode (ADR-0007).
 */
final class InvalidAttempt extends DomainException
{
    public static function practiceNeedsSection(): self
    {
        return new self('A practice attempt needs the section to practise.');
    }

    public static function testTakesWholeExam(): self
    {
        return new self('A test attempt covers the whole exam, not one section.');
    }

    public static function sectionNotInVersion(int $sectionId, int $examVersionId): self
    {
        return new self("Section [{$sectionId}] is not part of exam version [{$examVersionId}].");
    }
}
