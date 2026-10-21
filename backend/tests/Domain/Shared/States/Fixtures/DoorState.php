<?php

declare(strict_types=1);

namespace Tests\Domain\Shared\States\Fixtures;

use Domain\Shared\States\State;

/**
 * Test-only state family: Closed <-> Open, Closed <-> HalfOpen, Closed -> Locked (terminal).
 */
abstract class DoorState extends State
{
    public static function transitions(): array
    {
        return [
            Closed::class => [Open::class, HalfOpen::class, Locked::class],
            Open::class => [Closed::class],
            HalfOpen::class => [Closed::class],
            Locked::class => [],
        ];
    }
}
