<?php

declare(strict_types=1);

namespace Domain\Exam\Data;

use Spatie\LaravelData\Data;

final class CreateNewVersionData extends Data
{
    /**
     * @param  int  $examVersionId  the published version to start from
     */
    public function __construct(
        public readonly int $learnerId,
        public readonly int $examVersionId,
    ) {}
}
