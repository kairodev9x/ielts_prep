<?php

declare(strict_types=1);

namespace Domain\Shared\Enums;

/**
 * IELTS question types (docs/GLOSSARY.md). Shared because Exam stores them,
 * Practice scores by them and LearnerProfile measures mastery per type.
 */
enum QuestionType: string
{
    case TrueFalseNotGiven = 'true_false_not_given';
    case YesNoNotGiven = 'yes_no_not_given';
    case MultipleChoice = 'multiple_choice';
    case MultipleChoiceMulti = 'multiple_choice_multi';
    case MatchingHeadings = 'matching_headings';
    case MatchingInformation = 'matching_information';
    case MatchingFeatures = 'matching_features';
    case MatchingSentenceEndings = 'matching_sentence_endings';
    case SentenceCompletion = 'sentence_completion';
    case SummaryCompletion = 'summary_completion';
    case SummaryCompletionFromList = 'summary_completion_from_list';
    case DiagramLabelCompletion = 'diagram_label_completion';
    case ShortAnswer = 'short_answer';
}
