<?php

declare(strict_types=1);

namespace App\Learner\Policies;

use App\Models\User;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Import\Models\ImportJob;
use Domain\Practice\Models\Attempt;

/**
 * A learner may only see and change their own records (ADR-0006).
 */
final class LearnerOwnsRecord
{
    public function view(User $learner, Exam|ExamVersion|Section|QuestionGroup|Question|ImportJob|Attempt|WritingSubmission $record): bool
    {
        return $record->learner_id === $learner->id;
    }

    public function update(User $learner, Exam|ExamVersion|Section|QuestionGroup|Question|ImportJob|Attempt|WritingSubmission $record): bool
    {
        return $record->learner_id === $learner->id;
    }
}
