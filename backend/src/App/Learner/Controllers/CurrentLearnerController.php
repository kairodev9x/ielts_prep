<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\LearnerResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

final class CurrentLearnerController
{
    public function __invoke(#[CurrentUser] User $learner): LearnerResource
    {
        return LearnerResource::fromModel($learner);
    }
}
