<?php

declare(strict_types=1);

namespace Database\Factories\Exam;

use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
final class SectionFactory extends Factory
{
    protected $model = Section::class;

    public function definition(): array
    {
        return [
            'exam_version_id' => ExamVersion::factory(),
            'learner_id' => fn (array $attributes): int => ExamVersion::query()->whereKey($attributes['exam_version_id'])->firstOrFail()->learner_id,
            'position' => 1,
            'title' => rtrim(fake()->sentence(4), '.'),
            'passage' => fake()->paragraphs(6, true),
        ];
    }
}
