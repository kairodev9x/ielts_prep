<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Import\ValueObjects\PageRange;

final class PageRangeResource extends ApiResource
{
    public function __construct(
        public readonly int $from,
        public readonly int $to,
    ) {}

    public static function fromValueObject(?PageRange $range): ?self
    {
        return $range === null ? null : new self($range->from, $range->to);
    }
}
