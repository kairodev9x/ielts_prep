<?php

declare(strict_types=1);

namespace Domain\Practice\States;

use Domain\Shared\States\State;

/**
 * Answers are saved while InProgress; a submitted attempt is frozen and then scored.
 */
abstract class AttemptState extends State
{
    public static function transitions(): array
    {
        return [
            InProgress::class => [Submitted::class],
            Submitted::class => [Scored::class],
            Scored::class => [],
        ];
    }
}
