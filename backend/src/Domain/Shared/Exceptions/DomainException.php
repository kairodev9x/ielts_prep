<?php

declare(strict_types=1);

namespace Domain\Shared\Exceptions;

use RuntimeException;

/**
 * Base for business-rule violations. App maps these to HTTP 409/422 in one place.
 */
abstract class DomainException extends RuntimeException
{
    /**
     * Structured facts about the violation that a client can act on (e.g. which questions
     * to fix). Keys are camelCase; the message stays for humans and logs.
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return [];
    }
}
