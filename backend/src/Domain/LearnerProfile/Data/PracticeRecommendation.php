<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Data;

use Domain\LearnerProfile\ValueObjects\Mastery;
use Domain\Shared\Enums\QuestionType;

/**
 * SPEC US-51: a weak question type and the passages worth practising it on.
 */
final readonly class PracticeRecommendation
{
    /**
     * @param  list<RecommendedPassage>  $passages  best first; empty when no exam has this type
     */
    public function __construct(
        public QuestionType $questionType,
        public Mastery $mastery,
        public array $passages,
    ) {}
}
