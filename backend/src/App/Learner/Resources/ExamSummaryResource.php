<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\States\Draft;
use Domain\Exam\States\Published;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\Skill;

/**
 * One exam in the library (S-20). Practice uses the latest published version; the
 * draft, if any, is what the review screen opens.
 */
final class ExamSummaryResource extends ApiResource
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly Module $module,
        public readonly Skill $skill,
        public readonly ?int $publishedVersionId,
        public readonly ?int $draftVersionId,
    ) {}

    public static function fromModel(Exam $exam): self
    {
        $exam->loadMissing('versions');

        return new self(
            id: $exam->id,
            title: $exam->title,
            module: $exam->module,
            skill: $exam->skill,
            publishedVersionId: $exam->versions->last(fn (ExamVersion $version): bool => $version->state instanceof Published)?->id,
            draftVersionId: $exam->versions->first(fn (ExamVersion $version): bool => $version->state instanceof Draft)?->id,
        );
    }
}
