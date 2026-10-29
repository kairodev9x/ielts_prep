<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\AddQuestionGroupRequest;
use App\Learner\Resources\ExamVersionResource;
use App\Models\User;
use Domain\Exam\Actions\AddQuestionGroup;
use Domain\Exam\Models\Section;
use Illuminate\Container\Attributes\CurrentUser;
use Symfony\Component\HttpFoundation\Response;

/**
 * SPEC US-12 AC7: 201 with the whole draft, since every later question is renumbered.
 */
final class AddQuestionGroupController
{
    public function __invoke(#[CurrentUser] User $learner, AddQuestionGroupRequest $request, Section $section, AddQuestionGroup $action): Response
    {
        return ExamVersionResource::fromModel($action->execute($request->toData($learner->id, $section)))
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
