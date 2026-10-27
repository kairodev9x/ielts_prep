<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;

final class WritingIssueResource extends ApiResource
{
    public function __construct(
        public readonly string $excerpt,
        public readonly string $suggestion,
        public readonly string $explanation,
    ) {}
}
