<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\Skill;

/**
 * A whole exam version for the review screen (S-12), answers included.
 */
final class ExamVersionResource extends ApiResource
{
    /**
     * @param  list<SectionResource>  $sections
     */
    public function __construct(
        public readonly int $id,
        public readonly int $examId,
        public readonly int $number,
        public readonly ExamVersionStatus $state,
        public readonly ?CarbonImmutable $publishedAt,
        public readonly string $title,
        public readonly Module $module,
        public readonly Skill $skill,
        public readonly array $sections,
    ) {}

    public static function fromModel(ExamVersion $version): self
    {
        $version->loadMissing('exam', 'sections.groups.questions');

        return new self(
            id: $version->id,
            examId: $version->exam_id,
            number: $version->number,
            state: ExamVersionStatus::of($version),
            publishedAt: $version->published_at,
            title: $version->exam->title,
            module: $version->exam->module,
            skill: $version->exam->skill,
            sections: array_values($version->sections->map(fn (Section $section): SectionResource => SectionResource::fromModel($section))->all()),
        );
    }
}
