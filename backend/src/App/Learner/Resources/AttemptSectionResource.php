<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Exam\Contracts\Data\QuestionGroupSnapshot;
use Domain\Exam\Contracts\Data\SectionSnapshot;

final class AttemptSectionResource extends ApiResource
{
    /**
     * @param  list<AttemptGroupResource>  $groups
     */
    public function __construct(
        public readonly int $id,
        public readonly int $position,
        public readonly ?string $title,
        public readonly ?string $passage,
        public readonly array $groups,
    ) {}

    public static function fromSnapshot(SectionSnapshot $section): self
    {
        return new self(
            id: $section->id,
            position: $section->position,
            title: $section->title,
            passage: $section->passage,
            groups: array_map(fn (QuestionGroupSnapshot $group): AttemptGroupResource => AttemptGroupResource::fromSnapshot($group), $section->groups),
        );
    }
}
