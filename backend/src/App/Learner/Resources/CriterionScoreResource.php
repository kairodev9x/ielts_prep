<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Domain\Assessment\ValueObjects\CriterionScore;
use Domain\Assessment\ValueObjects\WritingIssue;
use Domain\Shared\Enums\WritingCriterion;

final class CriterionScoreResource extends ApiResource
{
    /**
     * @param  list<WritingIssueResource>  $issues
     */
    public function __construct(
        public readonly WritingCriterion $criterion,
        public readonly float $band,
        public readonly string $feedback,
        public readonly array $issues,
    ) {}

    public static function fromValueObject(CriterionScore $score): self
    {
        return new self(
            criterion: $score->criterion,
            band: $score->band->value,
            feedback: $score->feedback,
            issues: array_map(
                fn (WritingIssue $issue): WritingIssueResource => new WritingIssueResource($issue->excerpt, $issue->suggestion, $issue->explanation),
                $score->issues,
            ),
        );
    }
}
