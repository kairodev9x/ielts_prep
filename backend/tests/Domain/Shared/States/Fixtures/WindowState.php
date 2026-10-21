<?php

declare(strict_types=1);

namespace Tests\Domain\Shared\States\Fixtures;

use Domain\Shared\States\State;

/**
 * A second, unrelated family to check that states of one family are rejected by another.
 */
abstract class WindowState extends State
{
    public static function transitions(): array
    {
        return [Shut::class => []];
    }
}
