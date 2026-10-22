<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\MasteryOverviewResource;
use App\Models\User;
use Domain\LearnerProfile\Readers\MasteryOverviewReader;
use Illuminate\Container\Attributes\CurrentUser;

final class ShowMasteryController
{
    public function __invoke(#[CurrentUser] User $learner, MasteryOverviewReader $reader): MasteryOverviewResource
    {
        return MasteryOverviewResource::fromOverview($reader->read($learner->id));
    }
}
