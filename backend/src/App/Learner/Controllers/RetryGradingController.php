<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\WritingSubmissionResource;
use App\Models\User;
use Domain\Assessment\Actions\RetryGrading;
use Domain\Assessment\Data\RetryGradingData;
use Domain\Assessment\Models\WritingSubmission;
use Illuminate\Container\Attributes\CurrentUser;

/**
 * "Chấm lại" (SPEC US-40 AC4).
 */
final class RetryGradingController
{
    public function __invoke(#[CurrentUser] User $learner, WritingSubmission $writingSubmission, RetryGrading $action): WritingSubmissionResource
    {
        return WritingSubmissionResource::fromModel($action->execute(new RetryGradingData($learner->id, $writingSubmission->id)));
    }
}
