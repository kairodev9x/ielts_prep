<?php

declare(strict_types=1);

namespace Domain\Practice\Data;

use Domain\Practice\Models\Attempt;

/**
 * An attempt the learner can continue, with what the home screen shows about it.
 */
final readonly class AttemptInProgress
{
    /**
     * @param  int|null  $sectionPosition  the passage practised (1–3); null in Test mode
     */
    public function __construct(
        public Attempt $attempt,
        public string $examTitle,
        public ?int $sectionPosition,
        public int $answeredCount,
        public int $questionCount,
    ) {}
}
