<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\ExamVersionResource;
use App\Models\User;
use Domain\Exam\Actions\AddQuestion;
use Domain\Exam\Data\AddQuestionData;
use Domain\Exam\Models\QuestionGroup;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SPEC US-12 AC7: 201 with the whole draft, since every later question is renumbered.
 */
final class AddQuestionController
{
    public function __invoke(#[CurrentUser] User $learner, Request $request, QuestionGroup $questionGroup, AddQuestion $action): Response
    {
        return ExamVersionResource::fromModel($action->execute(new AddQuestionData($learner->id, $questionGroup->id)))
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
