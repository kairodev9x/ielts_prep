<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\ImportResource;
use Domain\Import\Models\ImportJob;

final class ShowImportController
{
    public function __invoke(ImportJob $importJob): ImportResource
    {
        return ImportResource::fromModel($importJob);
    }
}
