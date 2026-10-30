<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\ListExamsRequest;
use App\Learner\Resources\ExamSummaryResource;
use App\Models\User;
use Domain\Exam\Models\Exam;
use Domain\Practice\Readers\ExamAttemptSummaryReader;
use Illuminate\Container\Attributes\CurrentUser;
use Spatie\LaravelData\DataCollection;

final class ListExamsController
{
    /**
     * @return DataCollection<int, ExamSummaryResource>
     */
    public function __invoke(#[CurrentUser] User $learner, ListExamsRequest $request, ExamAttemptSummaryReader $attempts): DataCollection
    {
        $exams = Exam::query()->libraryOf($learner->id, $request->archived())->get();
        $summaries = $attempts->read($learner->id, $exams->mapWithKeys(fn (Exam $exam): array => [$exam->id => $exam->versionIds()])->all());

        return ExamSummaryResource::collect(
            $exams->map(fn (Exam $exam): ExamSummaryResource => ExamSummaryResource::fromModel($exam, $summaries[$exam->id])),
            DataCollection::class,
        )->wrap('data');
    }
}
