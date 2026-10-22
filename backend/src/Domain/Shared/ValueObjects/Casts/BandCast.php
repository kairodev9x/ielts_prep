<?php

declare(strict_types=1);

namespace Domain\Shared\ValueObjects\Casts;

use Domain\Shared\ValueObjects\Band;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use UnexpectedValueException;

/**
 * Stores a Band in a decimal(2,1) column; the database returns it as a string such as "6.5".
 *
 * @implements CastsAttributes<Band, mixed>
 */
final readonly class BandCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Band
    {
        if ($value === null) {
            return null;
        }

        if (! is_numeric($value)) {
            throw new UnexpectedValueException("Stored band for [{$key}] must be numeric.");
        }

        return new Band((float) $value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! $value instanceof Band) {
            throw new InvalidArgumentException("Value for [{$key}] must be a Band.");
        }

        return (string) $value;
    }
}
