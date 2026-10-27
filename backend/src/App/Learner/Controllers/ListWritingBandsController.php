<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\WritingBandPointResource;
use App\Models\User;
use Domain\Assessment\Models\WritingSubmission;
use Illuminate\Container\Attributes\CurrentUser;
use Spatie\LaravelData\DataCollection;

final class ListWritingBandsController
{
    /**
     * @return DataCollection<int, WritingBandPointResource>
     */
    public function __invoke(#[CurrentUser] User $learner): DataCollection
    {
        return WritingBandPointResource::collect(WritingSubmission::query()->bandHistoryOf($learner->id)->get(), DataCollection::class)->wrap('data');
    }
}
