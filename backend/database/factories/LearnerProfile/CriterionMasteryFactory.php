<?php

declare(strict_types=1);

namespace Database\Factories\LearnerProfile;

use App\Models\User;
use Domain\LearnerProfile\Models\CriterionMastery;
use Domain\Shared\Enums\WritingCriterion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CriterionMastery>
 */
final class CriterionMasteryFactory extends Factory
{
    protected $model = CriterionMastery::class;

    public function definition(): array
    {
        return [
            'learner_id' => User::factory(),
            'criterion' => WritingCriterion::TaskResponse,
            'average_band' => 6.5,
            'sample_size' => 5,
        ];
    }
}
