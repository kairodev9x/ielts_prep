<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\ExamVersionResource;
use App\Models\User;
use Domain\Exam\Actions\RemoveQuestionGroup;
use Domain\Exam\Data\RemoveQuestionGroupData;
use Domain\Exam\Models\QuestionGroup;
use Illuminate\Container\Attributes\CurrentUser;

/**
 * SPEC US-12 AC7: answers with the whole draft, since every later question is renumbered.
 */
final class RemoveQuestionGroupController
{
    public function __invoke(#[CurrentUser] User $learner, QuestionGroup $questionGroup, RemoveQuestionGroup $action): ExamVersionResource
    {
        return ExamVersionResource::fromModel($action->execute(new RemoveQuestionGroupData($learner->id, $questionGroup->id)));
    }
}
