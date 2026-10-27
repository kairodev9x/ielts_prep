<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\WritingSubmissionResource;
use Domain\Assessment\Models\WritingSubmission;

final class ShowWritingSubmissionController
{
    public function __invoke(WritingSubmission $writingSubmission): WritingSubmissionResource
    {
        return WritingSubmissionResource::fromModel($writingSubmission);
    }
}
