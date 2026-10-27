<?php

declare(strict_types=1);

namespace Domain\Practice\Scoring;

use Domain\Shared\Enums\QuestionType;

/**
 * Picks the policy for a question type. The match is exhaustive, so a new QuestionType
 * cannot be added without deciding how it is marked. Every Reading type of the MVP is
 * marked question by question against its accepted answers, except "Choose TWO" whose
 * letters count in either order.
 */
final class ScoringPolicyResolver
{
    public function for(QuestionType $type): ScoringPolicy
    {
        return match ($type) {
            QuestionType::TrueFalseNotGiven,
            QuestionType::YesNoNotGiven,
            QuestionType::MultipleChoice,
            QuestionType::MatchingHeadings,
            QuestionType::MatchingInformation,
            QuestionType::MatchingFeatures,
            QuestionType::MatchingSentenceEndings,
            QuestionType::SummaryCompletionFromList,
            QuestionType::SentenceCompletion,
            QuestionType::SummaryCompletion,
            QuestionType::DiagramLabelCompletion,
            QuestionType::ShortAnswer => new AcceptedAnswerPolicy,
            QuestionType::MultipleChoiceMulti => new AnyOrderLettersPolicy,
        };
    }
}
