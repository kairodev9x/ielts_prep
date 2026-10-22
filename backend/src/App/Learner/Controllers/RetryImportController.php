<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\ImportResource;
use App\Models\User;
use Domain\Import\Actions\RetryImport;
use Domain\Import\Data\RetryImportData;
use Domain\Import\Models\ImportJob;
use Illuminate\Container\Attributes\CurrentUser;

/**
 * "Thử lại" on a failed import (SPEC US-11 AC3): extracts the stored PDF again.
 */
final class RetryImportController
{
    public function __invoke(#[CurrentUser] User $learner, ImportJob $importJob, RetryImport $action): ImportResource
    {
        return ImportResource::fromModel($action->execute(new RetryImportData($learner->id, $importJob->id)));
    }
}
