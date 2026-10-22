<?php

declare(strict_types=1);

namespace Domain\Import\ValueObjects\Casts;

use Domain\Import\ValueObjects\PageRange;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use UnexpectedValueException;

/**
 * Stores a PageRange in two columns, `<prefix>_from` and `<prefix>_to`:
 * `'question_pages' => PageRangeCast::class.':question_page'`.
 *
 * @implements CastsAttributes<PageRange, mixed>
 */
final readonly class PageRangeCast implements CastsAttributes
{
    public function __construct(private string $prefix) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?PageRange
    {
        $from = $attributes["{$this->prefix}_from"] ?? null;
        $to = $attributes["{$this->prefix}_to"] ?? null;

        if ($from === null && $to === null) {
            return null;
        }

        if (! is_numeric($from) || ! is_numeric($to)) {
            throw new UnexpectedValueException("Stored page range [{$key}] is incomplete.");
        }

        // Integer columns may come back from the driver as numeric strings.
        return new PageRange((int) $from, (int) $to);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, int|null>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value !== null && ! $value instanceof PageRange) {
            throw new InvalidArgumentException("Value for [{$key}] must be a PageRange or null.");
        }

        return [
            "{$this->prefix}_from" => $value?->from,
            "{$this->prefix}_to" => $value?->to,
        ];
    }
}
