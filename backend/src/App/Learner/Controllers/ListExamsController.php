<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\ExamSummaryResource;
use App\Models\User;
use Domain\Exam\Models\Exam;
use Illuminate\Container\Attributes\CurrentUser;
use Spatie\LaravelData\DataCollection;

final class ListExamsController
{
    /**
     * @return DataCollection<int, ExamSummaryResource>
     */
    public function __invoke(#[CurrentUser] User $learner): DataCollection
    {
        return ExamSummaryResource::collect(Exam::query()->libraryOf($learner->id)->get(), DataCollection::class)->wrap('data');
    }
}
