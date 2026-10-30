<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\Exam\Data\ExamVersionLabel;
use Domain\Practice\Enums\AttemptMode;
use Domain\Practice\Models\Attempt;
use LogicException;

/**
 * One row of S-32 (SPEC US-34 AC1): the attempt from Practice, named by Exam.
 */
final class AttemptHistoryItemResource extends ApiResource
{
    /**
     * @param  int|null  $sectionPosition  the passage practised; null for a test
     * @param  float|null  $band  Test mode only
     */
    public function __construct(
        public readonly int $id,
        public readonly int $examId,
        public readonly string $examTitle,
        public readonly AttemptMode $mode,
        public readonly ?int $sectionPosition,
        public readonly ?string $sectionTitle,
        public readonly int $rawScore,
        public readonly int $questionCount,
        public readonly ?float $band,
        public readonly CarbonImmutable $submittedAt,
    ) {}

    public static function fromModel(Attempt $attempt, ExamVersionLabel $label): self
    {
        $section = $label->section($attempt->section_id);

        return new self(
            id: $attempt->id,
            examId: $label->examId,
            examTitle: $label->examTitle,
            mode: $attempt->mode,
            sectionPosition: $section?->position,
            sectionTitle: $section?->title,
            rawScore: $attempt->raw_score ?? throw new LogicException('A scored attempt has a raw score.'),
            questionCount: $attempt->question_count ?? throw new LogicException('A scored attempt has a question count.'),
            band: $attempt->band?->value,
            submittedAt: $attempt->submitted_at ?? throw new LogicException('A scored attempt was submitted.'),
        );
    }
}
