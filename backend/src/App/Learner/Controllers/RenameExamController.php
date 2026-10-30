<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\RenameExamRequest;
use App\Models\User;
use Domain\Exam\Actions\RenameExam;
use Domain\Exam\Models\Exam;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;

/** "Đổi tên" in the library (SPEC US-21): 204, the library reloads its list. */
final class RenameExamController
{
    public function __invoke(#[CurrentUser] User $learner, RenameExamRequest $request, Exam $exam, RenameExam $action): Response
    {
        $action->execute($request->toData($learner->id, $exam));

        return response()->noContent();
    }
}
