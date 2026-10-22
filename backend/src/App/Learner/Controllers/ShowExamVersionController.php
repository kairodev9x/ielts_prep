<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\ExamVersionResource;
use Domain\Exam\Models\ExamVersion;

final class ShowExamVersionController
{
    public function __invoke(ExamVersion $examVersion): ExamVersionResource
    {
        return ExamVersionResource::fromModel($examVersion);
    }
}
