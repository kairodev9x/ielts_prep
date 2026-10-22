<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\StartImportRequest;
use App\Learner\Resources\ImportResource;
use App\Models\User;
use Domain\Import\Actions\StartImport;
use Illuminate\Container\Attributes\CurrentUser;
use Symfony\Component\HttpFoundation\Response;

/**
 * Upload a PDF to extract (SPEC US-10): 201 with the import, which is extracted on the queue.
 */
final class StartImportController
{
    public function __invoke(#[CurrentUser] User $learner, StartImportRequest $request, StartImport $action): Response
    {
        return ImportResource::fromModel($action->execute($request->toData($learner->id)))
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
