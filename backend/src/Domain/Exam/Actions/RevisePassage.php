<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Data\RevisePassageData;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;
use Illuminate\Support\Facades\DB;

/**
 * Edits a section's title and passage text while its version is a Draft (SPEC US-12 AC2).
 */
final class RevisePassage
{
    public function execute(RevisePassageData $data): Section
    {
        return DB::transaction(function () use ($data): Section {
            $section = Section::query()->ownedBy($data->learnerId)->findOrFail($data->sectionId);

            ExamVersion::query()->lockForUpdate()->findOrFail($section->exam_version_id)->ensureIsDraft();

            $section->title = $data->title;
            $section->passage = $data->passage;
            $section->save();

            return $section;
        });
    }
}
