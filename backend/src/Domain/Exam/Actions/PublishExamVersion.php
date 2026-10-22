<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Data\PublishExamVersionData;
use Domain\Exam\Events\ExamPublished;
use Domain\Exam\Models\ExamVersion;
use Illuminate\Support\Facades\DB;

/**
 * Publishes a complete draft (SPEC US-12 AC5–AC6); the rules live in ExamVersion::publish().
 */
final class PublishExamVersion
{
    public function execute(PublishExamVersionData $data): ExamVersion
    {
        return DB::transaction(function () use ($data): ExamVersion {
            $version = ExamVersion::query()
                ->ownedBy($data->learnerId)
                ->lockForUpdate()
                ->findOrFail($data->examVersionId);

            $version->publish();

            event(new ExamPublished(
                learnerId: $data->learnerId,
                examId: $version->exam_id,
                examVersionId: $version->id,
            ));

            return $version;
        });
    }
}
