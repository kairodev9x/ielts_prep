<?php

declare(strict_types=1);

namespace Database\Factories\LearnerProfile;

use App\Models\User;
use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestionTypeMastery>
 */
final class QuestionTypeMasteryFactory extends Factory
{
    protected $model = QuestionTypeMastery::class;

    public function definition(): array
    {
        return [
            'learner_id' => User::factory(),
            'question_type' => QuestionType::TrueFalseNotGiven,
            'mastery' => 0.75,
            'sample_size' => 20,
        ];
    }
}
