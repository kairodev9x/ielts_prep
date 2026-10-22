<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\ExamVersionResource;
use App\Models\User;
use Domain\Exam\Actions\PublishExamVersion;
use Domain\Exam\Data\PublishExamVersionData;
use Domain\Exam\Models\ExamVersion;
use Illuminate\Container\Attributes\CurrentUser;

final class PublishExamVersionController
{
    public function __invoke(#[CurrentUser] User $learner, ExamVersion $examVersion, PublishExamVersion $action): ExamVersionResource
    {
        return ExamVersionResource::fromModel(
            $action->execute(new PublishExamVersionData($learner->id, $examVersion->id)),
        );
    }
}
