<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\SubmitEssayRequest;
use App\Learner\Resources\WritingSubmissionResource;
use App\Models\User;
use Domain\Assessment\Actions\SubmitEssay;
use Illuminate\Container\Attributes\CurrentUser;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Nộp bài" (SPEC US-40): 201 with the essay, graded on the queue.
 */
final class SubmitEssayController
{
    public function __invoke(#[CurrentUser] User $learner, SubmitEssayRequest $request, SubmitEssay $action): Response
    {
        return WritingSubmissionResource::fromModel($action->execute($request->toData($learner->id)))
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
