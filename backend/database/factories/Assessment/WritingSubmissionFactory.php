<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\Assessment\Enums\GradingFailure;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Assessment\States\Failed;
use Domain\Assessment\States\Graded;
use Domain\Assessment\States\Grading;
use Domain\Assessment\States\Submitted;
use Domain\Assessment\ValueObjects\CriterionScore;
use Domain\Assessment\ValueObjects\CriterionScores;
use Domain\Assessment\ValueObjects\WritingIssue;
use Domain\Shared\Enums\WritingCriterion;
use Domain\Shared\ValueObjects\Band;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WritingSubmission>
 */
final class WritingSubmissionFactory extends Factory
{
    protected $model = WritingSubmission::class;

    public function definition(): array
    {
        $essay = trim(str_repeat('Some people believe that cities should invest more in public transport. ', 25));

        return [
            'learner_id' => User::factory(),
            'state' => new Submitted,
            'prompt' => 'Some people think governments should spend more on public transport than on roads. To what extent do you agree or disagree?',
            'essay' => $essay,
            'word_count' => str_word_count($essay),
            'submitted_at' => CarbonImmutable::now(),
        ];
    }

    public function grading(): static
    {
        return $this->state(['state' => new Grading]);
    }

    /**
     * @param  array<string, float>  $bands  by WritingCriterion value; 6.5 for any not given
     */
    public function graded(array $bands = []): static
    {
        $scores = self::scores($bands);

        return $this->state([
            'state' => new Graded,
            'criterion_scores' => $scores,
            'overall_band' => $scores->overallBand(),
            'graded_at' => CarbonImmutable::now(),
            'ai_model' => 'claude-opus-5-5',
            'input_tokens' => 2_400,
            'output_tokens' => 1_800,
        ]);
    }

    public function failed(): static
    {
        return $this->state([
            'state' => new Failed,
            'failure_code' => GradingFailure::InvalidAiResponse,
            'failure_reason' => 'The AI response was not valid JSON.',
        ]);
    }

    /**
     * @param  array<string, float>  $bands
     */
    public static function scores(array $bands = []): CriterionScores
    {
        return new CriterionScores(array_map(
            fn (WritingCriterion $criterion): CriterionScore => new CriterionScore(
                criterion: $criterion,
                band: new Band($bands[$criterion->value] ?? 6.5),
                feedback: 'Clear position, but some ideas need more support.',
                issues: [new WritingIssue('cities should invest', 'cities ought to invest', 'A more formal modal verb.')],
            ),
            WritingCriterion::cases(),
        ));
    }
}
