<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\AttemptResultResource;
use App\Models\User;
use Domain\Practice\Actions\OpenAttemptResult;
use Domain\Practice\Data\OpenAttemptData;
use Domain\Practice\Models\Attempt;
use Illuminate\Container\Attributes\CurrentUser;

final class ShowAttemptResultController
{
    public function __invoke(#[CurrentUser] User $learner, Attempt $attempt, OpenAttemptResult $action): AttemptResultResource
    {
        return AttemptResultResource::fromSheet($action->execute(new OpenAttemptData($learner->id, $attempt->id)));
    }
}
