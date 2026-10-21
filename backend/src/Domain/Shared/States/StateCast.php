<?php

declare(strict_types=1);

namespace Domain\Shared\States;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use UnexpectedValueException;

/**
 * Stores a state as its name and reads it back as a state of the given family.
 *
 * @implements CastsAttributes<State, State|string>
 */
final readonly class StateCast implements CastsAttributes
{
    /**
     * @param  class-string<State>  $family
     */
    public function __construct(private string $family) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?State
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw new UnexpectedValueException("Stored state for [{$key}] must be a string.");
        }

        return $this->family::fromName($value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            return $this->family::fromName($value)::name();
        }

        if ($value instanceof $this->family) {
            return $value::name();
        }

        throw new InvalidArgumentException("Value for [{$key}] must be a {$this->family} or its name.");
    }
}
