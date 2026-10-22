<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Requests\SaveAnswerRequest;
use App\Learner\Resources\SavedAnswerResource;
use App\Models\User;
use Domain\Practice\Actions\SaveAnswer;
use Domain\Practice\Models\Attempt;
use Illuminate\Container\Attributes\CurrentUser;

/**
 * Autosave (SPEC US-30 AC3). Sending the same answer again is harmless.
 */
final class SaveAnswerController
{
    public function __invoke(#[CurrentUser] User $learner, SaveAnswerRequest $request, Attempt $attempt, int $questionId, SaveAnswer $action): SavedAnswerResource
    {
        return SavedAnswerResource::fromModel($action->execute($request->toData($learner->id, $attempt, $questionId)));
    }
}
