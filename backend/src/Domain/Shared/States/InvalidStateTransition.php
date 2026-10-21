<?php

declare(strict_types=1);

namespace Domain\Shared\States;

use Domain\Shared\Exceptions\DomainException;

final class InvalidStateTransition extends DomainException
{
    /**
     * @param  class-string<State>  $to
     */
    public static function between(State $from, string $to): self
    {
        return new self(sprintf('Cannot transition from [%s] to [%s].', $from::name(), $to::name()));
    }
}
