<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\StartAttemptRequest;
use App\Learner\Resources\SubmittedAttemptResource;
use App\Models\User;
use Domain\Practice\Actions\StartAttempt;
use Illuminate\Container\Attributes\CurrentUser;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Luyện tập" / "Thi thử" (SPEC US-30, US-31): 201 with a new attempt, or 200 with the
 * one already in progress ("Tiếp tục", US-20 AC3). The screen then opens the attempt.
 */
final class StartAttemptController
{
    public function __invoke(#[CurrentUser] User $learner, StartAttemptRequest $request, StartAttempt $action): Response
    {
        $attempt = $action->execute($request->toData($learner->id));

        return SubmittedAttemptResource::fromModel($attempt)
            ->toResponse($request)
            ->setStatusCode($attempt->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK);
    }
}
