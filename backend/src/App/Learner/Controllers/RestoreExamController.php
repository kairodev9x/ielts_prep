<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Models\User;
use Domain\Exam\Actions\RestoreExam;
use Domain\Exam\Models\Exam;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;

/** SPEC US-22: 204, the library reloads its lists. */
final class RestoreExamController
{
    public function __invoke(#[CurrentUser] User $learner, Exam $exam, RestoreExam $action): Response
    {
        $action->execute($learner->id, $exam->id);

        return response()->noContent();
    }
}
