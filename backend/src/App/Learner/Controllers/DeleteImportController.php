<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Models\User;
use Domain\Import\Actions\DeleteImport;
use Domain\Import\Data\DeleteImportData;
use Domain\Import\Models\ImportJob;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;

/** "Xoá" on a failed import (SPEC US-11 AC5): 204, the list reloads. */
final class DeleteImportController
{
    public function __invoke(#[CurrentUser] User $learner, ImportJob $importJob, DeleteImport $action): Response
    {
        $action->execute(new DeleteImportData($learner->id, $importJob->id));

        return response()->noContent();
    }
}
