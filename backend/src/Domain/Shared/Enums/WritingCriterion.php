<?php

declare(strict_types=1);

namespace Domain\Shared\Enums;

/**
 * The four public criteria of IELTS Writing Task 2 (GLOSSARY: WritingCriterion). Shared
 * because Assessment grades by them and LearnerProfile measures mastery per criterion.
 */
enum WritingCriterion: string
{
    case TaskResponse = 'task_response';
    case CoherenceCohesion = 'coherence_cohesion';
    case LexicalResource = 'lexical_resource';
    case GrammaticalRange = 'grammatical_range';
}
