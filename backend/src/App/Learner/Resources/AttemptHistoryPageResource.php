<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;

/** A page of S-32 (SPEC US-34 AC4): "Xem thêm" asks for `nextPage` while there is one. */
final class AttemptHistoryPageResource extends ApiResource
{
    /**
     * @param  list<AttemptHistoryItemResource>  $attempts
     */
    public function __construct(
        public readonly array $attempts,
        public readonly ?int $nextPage,
    ) {}
}
