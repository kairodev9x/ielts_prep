<?php

declare(strict_types=1);

namespace Domain\Import\States;

use Domain\Shared\States\State;

/**
 * An import runs on the queue; a failed one can be retried without uploading again (SPEC US-11 AC3).
 */
abstract class ImportJobState extends State
{
    public static function transitions(): array
    {
        return [
            Uploaded::class => [Extracting::class],
            Extracting::class => [Succeeded::class, Failed::class],
            Failed::class => [Extracting::class],
            Succeeded::class => [],
        ];
    }
}
