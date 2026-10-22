<?php

declare(strict_types=1);

namespace Database\Factories\LearnerProfile;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\LearnerProfile\Models\QuestionOutcome;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestionOutcome>
 */
final class QuestionOutcomeFactory extends Factory
{
    protected $model = QuestionOutcome::class;

    public function definition(): array
    {
        return [
            'learner_id' => User::factory(),
            'attempt_id' => fake()->numberBetween(1, 1_000_000),
            'question_id' => fake()->unique()->numberBetween(1, 1_000_000),
            'question_type' => QuestionType::TrueFalseNotGiven,
            'is_correct' => true,
            'occurred_at' => CarbonImmutable::now(),
        ];
    }
}
