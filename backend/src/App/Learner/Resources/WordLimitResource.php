<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Shared\ValueObjects\WordLimit;

final class WordLimitResource extends ApiResource
{
    public function __construct(
        public readonly int $maxWords,
        public readonly bool $allowsNumber,
    ) {}

    public static function fromValueObject(?WordLimit $wordLimit): ?self
    {
        return $wordLimit === null ? null : new self($wordLimit->maxWords, $wordLimit->allowsNumber);
    }
}
