<?php

declare(strict_types=1);

namespace Domain\Assessment\ValueObjects\Casts;

use Domain\Assessment\ValueObjects\CriterionScores;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use UnexpectedValueException;

/**
 * Stores the four criterion scores as a JSON list.
 *
 * @implements CastsAttributes<CriterionScores, mixed>
 */
final readonly class CriterionScoresCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CriterionScores
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw new UnexpectedValueException("Stored criterion scores for [{$key}] must be a JSON string.");
        }

        $data = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($data)) {
            throw new UnexpectedValueException("Stored criterion scores for [{$key}] must be a JSON list.");
        }

        return CriterionScores::fromArray($data);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! $value instanceof CriterionScores) {
            throw new InvalidArgumentException("Value for [{$key}] must be CriterionScores.");
        }

        return json_encode($value->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
