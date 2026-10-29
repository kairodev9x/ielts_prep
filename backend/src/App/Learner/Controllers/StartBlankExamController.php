<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\StartBlankExamRequest;
use App\Learner\Resources\ExamVersionResource;
use App\Models\User;
use Domain\Exam\Actions\StartBlankExamDraft;
use Illuminate\Container\Attributes\CurrentUser;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Soạn đề mới" (SPEC US-13): 201 with the new draft, which the screen opens for editing.
 */
final class StartBlankExamController
{
    public function __invoke(#[CurrentUser] User $learner, StartBlankExamRequest $request, StartBlankExamDraft $action): Response
    {
        return ExamVersionResource::fromModel($action->execute($request->toData($learner->id)))
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
