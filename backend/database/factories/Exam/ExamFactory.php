<?php

declare(strict_types=1);

namespace Database\Factories\Exam;

use App\Models\User;
use Domain\Exam\Models\Exam;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\Skill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
final class ExamFactory extends Factory
{
    protected $model = Exam::class;

    public function definition(): array
    {
        return [
            'learner_id' => User::factory(),
            'title' => sprintf(
                'Cambridge %d – Test %d – Reading',
                fake()->numberBetween(10, 19),
                fake()->numberBetween(1, 4),
            ),
            'module' => Module::Academic,
            'skill' => Skill::Reading,
        ];
    }

    public function generalTraining(): static
    {
        return $this->state(['module' => Module::GeneralTraining]);
    }
}
