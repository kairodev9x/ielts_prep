<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\AttemptResource;
use App\Models\User;
use Domain\Practice\Actions\OpenAttempt;
use Domain\Practice\Data\OpenAttemptData;
use Domain\Practice\Models\Attempt;
use Illuminate\Container\Attributes\CurrentUser;

final class ShowAttemptController
{
    public function __invoke(#[CurrentUser] User $learner, Attempt $attempt, OpenAttempt $action): AttemptResource
    {
        return AttemptResource::fromSheet($action->execute(new OpenAttemptData($learner->id, $attempt->id)));
    }
}
