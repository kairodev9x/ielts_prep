<?php

declare(strict_types=1);

namespace Domain\Shared\States;

use UnexpectedValueException;

/**
 * A stored state name that the family does not know: corrupt data or a missing migration,
 * not a business-rule violation.
 */
final class UnknownState extends UnexpectedValueException
{
    /**
     * @param  class-string<State>  $family
     */
    public static function named(string $name, string $family): self
    {
        return new self("Unknown state [{$name}] for [{$family}].");
    }
}
