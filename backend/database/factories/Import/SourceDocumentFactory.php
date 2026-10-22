<?php

declare(strict_types=1);

namespace Database\Factories\Import;

use Domain\Import\Models\ImportJob;
use Domain\Import\Models\SourceDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SourceDocument>
 */
final class SourceDocumentFactory extends Factory
{
    protected $model = SourceDocument::class;

    public function definition(): array
    {
        return [
            'import_job_id' => ImportJob::factory(),
            'learner_id' => fn (array $attributes): int => ImportJob::query()->whereKey($attributes['import_job_id'])->firstOrFail()->learner_id,
            'disk' => 'local',
            'path' => 'imports/'.fake()->uuid().'.pdf',
            'original_name' => 'cambridge-ielts-18.pdf',
            'size_bytes' => fake()->numberBetween(2_000_000, 40_000_000),
            'page_count' => 150,
            'sha256' => hash('sha256', fake()->uuid()),
        ];
    }
}
