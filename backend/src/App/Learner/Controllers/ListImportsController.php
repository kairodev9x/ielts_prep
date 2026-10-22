<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\ImportResource;
use App\Models\User;
use Domain\Import\Models\ImportJob;
use Illuminate\Container\Attributes\CurrentUser;
use Spatie\LaravelData\DataCollection;

final class ListImportsController
{
    /**
     * @return DataCollection<int, ImportResource>
     */
    public function __invoke(#[CurrentUser] User $learner): DataCollection
    {
        return ImportResource::collect(ImportJob::query()->listOf($learner->id)->get(), DataCollection::class)->wrap('data');
    }
}
