<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\CriterionOverviewResource;
use App\Models\User;
use Domain\LearnerProfile\Readers\CriterionOverviewReader;
use Illuminate\Container\Attributes\CurrentUser;

final class ShowWritingCriteriaController
{
    public function __invoke(#[CurrentUser] User $learner, CriterionOverviewReader $reader): CriterionOverviewResource
    {
        return CriterionOverviewResource::fromOverview($reader->read($learner->id));
    }
}
