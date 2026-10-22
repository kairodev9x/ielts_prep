<?php

declare(strict_types=1);

namespace Database\Factories\Practice;

use Carbon\CarbonImmutable;
use Domain\Exam\Models\ExamVersion;
use Domain\Practice\Enums\AttemptMode;
use Domain\Practice\Models\Attempt;
use Domain\Practice\States\InProgress;
use Domain\Practice\States\Scored;
use Domain\Practice\States\Submitted;
use Domain\Shared\ValueObjects\Band;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A Test-mode attempt in progress by default, on a published version of its learner.
 *
 * @extends Factory<Attempt>
 */
final class AttemptFactory extends Factory
{
    protected $model = Attempt::class;

    public function definition(): array
    {
        return [
            'exam_version_id' => fn (): int => ExamVersion::factory()->published()->create()->id,
            'learner_id' => fn (array $attributes): int => ExamVersion::query()->whereKey($attributes['exam_version_id'])->firstOrFail()->learner_id,
            'section_id' => null,
            'mode' => AttemptMode::Test,
            'state' => new InProgress,
            'started_at' => CarbonImmutable::now(),
            'deadline' => CarbonImmutable::now()->addMinutes(60),
        ];
    }

    public function forVersion(ExamVersion $version): static
    {
        return $this->state(['exam_version_id' => $version->id, 'learner_id' => $version->learner_id]);
    }

    /**
     * @param  int  $sectionId  the section practised (Exam domain id)
     */
    public function practice(int $sectionId): static
    {
        return $this->state(['mode' => AttemptMode::Practice, 'section_id' => $sectionId, 'deadline' => null]);
    }

    public function submitted(): static
    {
        return $this->state(['state' => new Submitted, 'submitted_at' => CarbonImmutable::now()]);
    }

    public function scored(int $rawScore = 30, int $questionCount = 40, ?Band $band = new Band(7.0)): static
    {
        return $this->state([
            'state' => new Scored,
            'submitted_at' => CarbonImmutable::now(),
            'scored_at' => CarbonImmutable::now(),
            'raw_score' => $rawScore,
            'question_count' => $questionCount,
            'band' => $band,
        ]);
    }
}
