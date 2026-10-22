<?php

declare(strict_types=1);

namespace Database\Factories\Practice;

use Domain\Practice\Models\Attempt;
use Domain\Practice\Models\AttemptAnswer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttemptAnswer>
 */
final class AttemptAnswerFactory extends Factory
{
    protected $model = AttemptAnswer::class;

    public function definition(): array
    {
        return [
            'attempt_id' => Attempt::factory(),
            'learner_id' => fn (array $attributes): int => Attempt::query()->whereKey($attributes['attempt_id'])->firstOrFail()->learner_id,
            'question_id' => fake()->unique()->numberBetween(1, 1_000_000),
            'answer' => 'TRUE',
            'is_correct' => null,
        ];
    }
}
