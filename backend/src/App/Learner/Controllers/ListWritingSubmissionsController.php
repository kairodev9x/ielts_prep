<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\WritingSubmissionSummaryResource;
use App\Models\User;
use Domain\Assessment\Models\WritingSubmission;
use Illuminate\Container\Attributes\CurrentUser;
use Spatie\LaravelData\DataCollection;

final class ListWritingSubmissionsController
{
    /**
     * @return DataCollection<int, WritingSubmissionSummaryResource>
     */
    public function __invoke(#[CurrentUser] User $learner): DataCollection
    {
        return WritingSubmissionSummaryResource::collect(WritingSubmission::query()->historyOf($learner->id)->get(), DataCollection::class)->wrap('data');
    }
}
