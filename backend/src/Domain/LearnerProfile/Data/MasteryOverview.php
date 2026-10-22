<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Data;

final readonly class MasteryOverview
{
    /**
     * @param  list<QuestionTypeStanding>  $standings  every question type, in QuestionType order
     * @param  list<QuestionTypeStanding>  $weaknesses  weakest first (ADR-0011)
     */
    public function __construct(
        public array $standings,
        public array $weaknesses,
    ) {}
}
