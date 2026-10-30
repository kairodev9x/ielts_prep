<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\ListAttemptsRequest;
use App\Learner\Resources\AttemptHistoryItemResource;
use App\Learner\Resources\AttemptHistoryPageResource;
use App\Models\User;
use Domain\Exam\Readers\ExamVersionLabelReader;
use Domain\Practice\Models\Attempt;
use Illuminate\Container\Attributes\CurrentUser;
use LogicException;

/**
 * S-32 Lịch sử làm bài (SPEC US-34): a page of attempts from Practice, named by Exam
 * through their version ids (CONVENTIONS §Controller, list of two domains).
 */
final class ListAttemptsController
{
    public const int PER_PAGE = 20;

    public function __invoke(#[CurrentUser] User $learner, ListAttemptsRequest $request, ExamVersionLabelReader $versions): AttemptHistoryPageResource
    {
        $page = Attempt::query()->historyOf($request->toFilter($learner->id))->simplePaginate(self::PER_PAGE, page: $request->page());
        $attempts = $page->getCollection();
        $labels = $versions->read($learner->id, array_values(array_unique($attempts->map(fn (Attempt $attempt): int => $attempt->exam_version_id)->all())));

        return new AttemptHistoryPageResource(
            attempts: array_values($attempts->map(fn (Attempt $attempt): AttemptHistoryItemResource => AttemptHistoryItemResource::fromModel(
                $attempt,
                $labels[$attempt->exam_version_id] ?? throw new LogicException("Version [{$attempt->exam_version_id}] of a learner's attempt is theirs."),
            ))->all()),
            nextPage: $page->hasMorePages() ? $page->currentPage() + 1 : null,
        );
    }
}
