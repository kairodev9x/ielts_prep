<?php

declare(strict_types=1);

namespace Support\Ai;

use RuntimeException;
use Throwable;

/**
 * The AI could not answer right now (network, rate limit, overload). Thrown on to the
 * queue, which retries the job with backoff.
 */
final class AiUnavailable extends RuntimeException
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self("The Claude API is unavailable: {$reason}", previous: $previous);
    }
}
