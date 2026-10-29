<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\ExamVersionResource;
use App\Models\User;
use Domain\Exam\Actions\RemoveQuestion;
use Domain\Exam\Data\RemoveQuestionData;
use Domain\Exam\Models\Question;
use Illuminate\Container\Attributes\CurrentUser;

/**
 * SPEC US-12 AC7: answers with the whole draft, since every later question is renumbered.
 */
final class RemoveQuestionController
{
    public function __invoke(#[CurrentUser] User $learner, Question $question, RemoveQuestion $action): ExamVersionResource
    {
        return ExamVersionResource::fromModel($action->execute(new RemoveQuestionData($learner->id, $question->id)));
    }
}
