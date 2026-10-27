<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\Practice\Data\AttemptInProgress;
use Domain\Practice\Enums\AttemptMode;

/**
 * One unfinished attempt on the home screen ("Tiếp tục", SPEC US-60 AC1).
 */
final class AttemptInProgressResource extends ApiResource
{
    /**
     * @param  int|null  $sectionPosition  the passage practised; null in Test mode
     */
    public function __construct(
        public readonly int $id,
        public readonly string $examTitle,
        public readonly AttemptMode $mode,
        public readonly ?int $sectionPosition,
        public readonly int $answeredCount,
        public readonly int $questionCount,
        public readonly CarbonImmutable $startedAt,
        public readonly ?CarbonImmutable $deadline,
    ) {}

    public static function fromData(AttemptInProgress $item): self
    {
        return new self(
            id: $item->attempt->id,
            examTitle: $item->examTitle,
            mode: $item->attempt->mode,
            sectionPosition: $item->sectionPosition,
            answeredCount: $item->answeredCount,
            questionCount: $item->questionCount,
            startedAt: $item->attempt->started_at,
            deadline: $item->attempt->deadline,
        );
    }
}
