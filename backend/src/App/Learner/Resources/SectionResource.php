<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;

final class SectionResource extends ApiResource
{
    /**
     * @param  list<QuestionGroupResource>  $groups
     */
    public function __construct(
        public readonly int $id,
        public readonly int $position,
        public readonly ?string $title,
        public readonly ?string $passage,
        public readonly array $groups,
    ) {}

    public static function fromModel(Section $section): self
    {
        $section->loadMissing('groups.questions');

        return new self(
            id: $section->id,
            position: $section->position,
            title: $section->title,
            passage: $section->passage,
            groups: array_values($section->groups->map(fn (QuestionGroup $group): QuestionGroupResource => QuestionGroupResource::fromModel($group))->all()),
        );
    }
}
