<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\ReviseQuestionGroupRequest;
use App\Learner\Resources\QuestionGroupResource;
use App\Models\User;
use Domain\Exam\Actions\ReviseQuestionGroup;
use Domain\Exam\Models\QuestionGroup;
use Illuminate\Container\Attributes\CurrentUser;

final class ReviseQuestionGroupController
{
    public function __invoke(#[CurrentUser] User $learner, ReviseQuestionGroupRequest $request, QuestionGroup $questionGroup, ReviseQuestionGroup $action): QuestionGroupResource
    {
        return QuestionGroupResource::fromModel($action->execute($request->toData($learner->id, $questionGroup)));
    }
}
