<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\SubmittedAttemptResource;
use App\Models\User;
use Domain\Practice\Actions\SubmitAttempt;
use Domain\Practice\Data\SubmitAttemptData;
use Domain\Practice\Models\Attempt;
use Illuminate\Container\Attributes\CurrentUser;

final class SubmitAttemptController
{
    public function __invoke(#[CurrentUser] User $learner, Attempt $attempt, SubmitAttempt $action): SubmittedAttemptResource
    {
        return SubmittedAttemptResource::fromModel($action->execute(new SubmitAttemptData($learner->id, $attempt->id)));
    }
}
