<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\ExamVersionResource;
use App\Models\User;
use Domain\Exam\Actions\CreateNewVersionFromPublished;
use Domain\Exam\Data\CreateNewVersionData;
use Domain\Exam\Models\ExamVersion;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Tạo phiên bản mới" (SPEC US-12 AC6): 201 with the new draft, or 200 with the draft
 * the exam already has.
 */
final class CreateNewVersionController
{
    public function __invoke(#[CurrentUser] User $learner, Request $request, ExamVersion $examVersion, CreateNewVersionFromPublished $action): Response
    {
        $draft = $action->execute(new CreateNewVersionData($learner->id, $examVersion->id));

        return ExamVersionResource::fromModel($draft)
            ->toResponse($request)
            ->setStatusCode($draft->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK);
    }
}
