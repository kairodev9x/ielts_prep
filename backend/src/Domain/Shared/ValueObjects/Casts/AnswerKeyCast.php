<?php

declare(strict_types=1);

namespace Domain\Shared\ValueObjects\Casts;

use Domain\Shared\ValueObjects\AnswerKey;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use UnexpectedValueException;

/**
 * Stores an AnswerKey as JSON: {"accepted": [...], "word_limit": {...}|null}.
 *
 * set() receives whatever was assigned (fill(), factories), so it checks the value itself.
 *
 * @implements CastsAttributes<AnswerKey, mixed>
 */
final readonly class AnswerKeyCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?AnswerKey
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw new UnexpectedValueException("Stored answer key for [{$key}] must be a JSON string.");
        }

        $data = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($data)) {
            throw new UnexpectedValueException("Stored answer key for [{$key}] must be a JSON object.");
        }

        return AnswerKey::fromArray($data);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! $value instanceof AnswerKey) {
            throw new InvalidArgumentException("Value for [{$key}] must be an AnswerKey.");
        }

        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
