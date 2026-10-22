<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\RevisePassageRequest;
use App\Learner\Resources\SectionResource;
use App\Models\User;
use Domain\Exam\Actions\RevisePassage;
use Domain\Exam\Models\Section;
use Illuminate\Container\Attributes\CurrentUser;

final class RevisePassageController
{
    public function __invoke(#[CurrentUser] User $learner, RevisePassageRequest $request, Section $section, RevisePassage $action): SectionResource
    {
        return SectionResource::fromModel($action->execute($request->toData($learner->id, $section)));
    }
}
