<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\Exam\Contracts\Data\SectionSnapshot;
use Domain\Practice\Data\AttemptSheet;
use Domain\Practice\Enums\AttemptMode;
use Domain\Practice\Models\AttemptAnswer;
use Domain\Shared\Enums\Module;

/**
 * The exam sheet of an attempt (S-30): the passages and questions it covers and the
 * answers saved so far. No answer key.
 */
final class AttemptResource extends ApiResource
{
    /**
     * @param  CarbonImmutable|null  $deadline  Test mode: the timer counts down to it (SPEC US-31 AC1)
     * @param  list<AttemptSectionResource>  $sections
     * @param  list<SavedAnswerResource>  $answers  answered questions only
     */
    public function __construct(
        public readonly int $id,
        public readonly int $examVersionId,
        public readonly string $examTitle,
        public readonly Module $module,
        public readonly AttemptMode $mode,
        public readonly AttemptStatus $status,
        public readonly CarbonImmutable $startedAt,
        public readonly ?CarbonImmutable $deadline,
        public readonly array $sections,
        public readonly array $answers,
    ) {}

    public static function fromSheet(AttemptSheet $sheet): self
    {
        $attempt = $sheet->attempt;

        return new self(
            id: $attempt->id,
            examVersionId: $attempt->exam_version_id,
            examTitle: $sheet->exam->title,
            module: $sheet->exam->module,
            mode: $attempt->mode,
            status: AttemptStatus::of($attempt),
            startedAt: $attempt->started_at,
            deadline: $attempt->deadline,
            sections: array_map(fn (SectionSnapshot $section): AttemptSectionResource => AttemptSectionResource::fromSnapshot($section), $sheet->sections()),
            answers: array_values($attempt->answers
                ->filter(fn (AttemptAnswer $answer): bool => $answer->answer !== null)
                ->map(fn (AttemptAnswer $answer): SavedAnswerResource => SavedAnswerResource::fromModel($answer))
                ->all()),
        );
    }
}
