<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\AttemptInProgressResource;
use App\Models\User;
use Domain\Practice\Data\AttemptInProgress;
use Domain\Practice\Readers\AttemptsInProgressReader;
use Illuminate\Container\Attributes\CurrentUser;
use Spatie\LaravelData\DataCollection;

final class ListAttemptsInProgressController
{
    /**
     * @return DataCollection<int, AttemptInProgressResource>
     */
    public function __invoke(#[CurrentUser] User $learner, AttemptsInProgressReader $reader): DataCollection
    {
        return AttemptInProgressResource::collect(
            array_map(fn (AttemptInProgress $item): AttemptInProgressResource => AttemptInProgressResource::fromData($item), $reader->read($learner->id)),
            DataCollection::class,
        )->wrap('data');
    }
}
