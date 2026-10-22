<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\BandPointResource;
use App\Models\User;
use Domain\Practice\Models\Attempt;
use Illuminate\Container\Attributes\CurrentUser;
use Spatie\LaravelData\DataCollection;

final class ListReadingBandsController
{
    /**
     * @return DataCollection<int, BandPointResource>
     */
    public function __invoke(#[CurrentUser] User $learner): DataCollection
    {
        return BandPointResource::collect(Attempt::query()->bandHistoryOf($learner->id)->get(), DataCollection::class)->wrap('data');
    }
}
