<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\ReviseQuestionRequest;
use App\Learner\Resources\QuestionResource;
use App\Models\User;
use Domain\Exam\Actions\ReviseQuestion;
use Domain\Exam\Models\Question;
use Illuminate\Container\Attributes\CurrentUser;

final class ReviseQuestionController
{
    public function __invoke(#[CurrentUser] User $learner, ReviseQuestionRequest $request, Question $question, ReviseQuestion $action): QuestionResource
    {
        return QuestionResource::fromModel($action->execute($request->toData($learner->id, $question)));
    }
}
