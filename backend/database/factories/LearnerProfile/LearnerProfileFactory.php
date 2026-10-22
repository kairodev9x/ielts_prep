<?php

declare(strict_types=1);

namespace Database\Factories\LearnerProfile;

use App\Models\User;
use Domain\LearnerProfile\Models\LearnerProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearnerProfile>
 */
final class LearnerProfileFactory extends Factory
{
    protected $model = LearnerProfile::class;

    public function definition(): array
    {
        return ['learner_id' => User::factory()];
    }
}
