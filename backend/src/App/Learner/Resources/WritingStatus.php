<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use Domain\Assessment\Models\WritingSubmission;

/**
 * The grading state as the API shows it: one case per state of WritingSubmissionState,
 * by its stored name. A new state without a case fails loudly.
 */
enum WritingStatus: string
{
    case Submitted = 'submitted';
    case Grading = 'grading';
    case Graded = 'graded';
    case Failed = 'failed';

    public static function of(WritingSubmission $submission): self
    {
        return self::from($submission->state::name());
    }
}
