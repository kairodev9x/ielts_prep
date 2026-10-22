<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Shared\Enums\QuestionType;

/**
 * Right answers per question type in one attempt (SPEC US-32 AC3).
 */
final class QuestionTypeResultResource extends ApiResource
{
    public function __construct(
        public readonly QuestionType $questionType,
        public readonly int $correct,
        public readonly int $total,
    ) {}
}
