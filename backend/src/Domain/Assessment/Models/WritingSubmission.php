<?php

declare(strict_types=1);

namespace Domain\Assessment\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Assessment\WritingSubmissionFactory;
use Domain\Assessment\Enums\GradingFailure;
use Domain\Assessment\QueryBuilders\WritingSubmissionQueryBuilder;
use Domain\Assessment\States\Failed;
use Domain\Assessment\States\Graded;
use Domain\Assessment\States\Grading;
use Domain\Assessment\States\WritingSubmissionState;
use Domain\Assessment\ValueObjects\Casts\CriterionScoresCast;
use Domain\Assessment\ValueObjects\CriterionScores;
use Domain\Shared\ValueObjects\Band;
use Domain\Shared\ValueObjects\Casts\BandCast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A Writing Task 2 essay sent for AI grading (GLOSSARY: WritingSubmission).
 *
 * @property-read int $id
 * @property int $learner_id
 * @property WritingSubmissionState $state
 * @property string $prompt the Task 2 question, as the learner typed it
 * @property string $essay
 * @property int $word_count
 * @property CarbonImmutable $submitted_at
 * @property Band|null $overall_band once graded
 * @property CriterionScores|null $criterion_scores once graded
 * @property CarbonImmutable|null $graded_at
 * @property GradingFailure|null $failure_code
 * @property string|null $failure_reason
 * @property string|null $ai_model
 * @property int|null $input_tokens
 * @property int|null $output_tokens
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 */
#[Fillable([
    'learner_id', 'state', 'prompt', 'essay', 'word_count', 'submitted_at', 'overall_band', 'criterion_scores',
    'graded_at', 'failure_code', 'failure_reason', 'ai_model', 'input_tokens', 'output_tokens',
])]
#[UseEloquentBuilder(WritingSubmissionQueryBuilder::class)]
final class WritingSubmission extends Model
{
    /** @use HasFactory<WritingSubmissionFactory> */
    use HasFactory;

    protected static function newFactory(): WritingSubmissionFactory
    {
        return WritingSubmissionFactory::new();
    }

    /**
     * Submitted → Grading, or Failed → Grading on retry. Clears the previous failure.
     */
    public function startGrading(): void
    {
        $this->state = $this->state->transitionTo(Grading::class);
        $this->failure_code = null;
        $this->failure_reason = null;
        $this->save();
    }

    public function markAsGraded(CriterionScores $scores, string $aiModel, int $inputTokens, int $outputTokens, CarbonImmutable $now): void
    {
        $this->state = $this->state->transitionTo(Graded::class);
        $this->criterion_scores = $scores;
        $this->overall_band = $scores->overallBand();
        $this->graded_at = $now;
        $this->ai_model = $aiModel;
        $this->input_tokens = $inputTokens;
        $this->output_tokens = $outputTokens;
        $this->save();
    }

    public function markAsFailed(GradingFailure $failure, string $reason): void
    {
        $this->state = $this->state->transitionTo(Failed::class);
        $this->failure_code = $failure;
        $this->failure_reason = $reason;
        $this->save();
    }

    protected function casts(): array
    {
        return [
            'state' => WritingSubmissionState::class,
            'word_count' => 'integer',
            'submitted_at' => 'datetime',
            'overall_band' => BandCast::class,
            'criterion_scores' => CriterionScoresCast::class,
            'graded_at' => 'datetime',
            'failure_code' => GradingFailure::class,
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
        ];
    }
}
