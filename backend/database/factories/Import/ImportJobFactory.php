<?php

declare(strict_types=1);

namespace Database\Factories\Import;

use App\Models\User;
use Domain\Import\Enums\ImportFailure;
use Domain\Import\Models\ImportJob;
use Domain\Import\Models\SourceDocument;
use Domain\Import\States\Extracting;
use Domain\Import\States\Failed;
use Domain\Import\States\Succeeded;
use Domain\Import\States\Uploaded;
use Domain\Import\ValueObjects\PageRange;
use Domain\Shared\Enums\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportJob>
 */
final class ImportJobFactory extends Factory
{
    protected $model = ImportJob::class;

    public function definition(): array
    {
        return [
            'learner_id' => User::factory(),
            'title' => sprintf('Cambridge %d – Test %d – Reading', fake()->numberBetween(10, 19), fake()->numberBetween(1, 4)),
            'module' => Module::Academic,
            'state' => new Uploaded,
            'question_pages' => new PageRange(18, 31),
            'answer_pages' => new PageRange(130, 131),
        ];
    }

    /**
     * With the uploaded PDF it was created from.
     */
    public function withSourceDocument(): static
    {
        return $this->afterCreating(function (ImportJob $importJob): void {
            SourceDocument::factory()->for($importJob)->create(['learner_id' => $importJob->learner_id]);
        });
    }

    public function extracting(): static
    {
        return $this->state(['state' => new Extracting]);
    }

    /**
     * @param  int  $examVersionId  the draft created in the Exam domain
     */
    public function succeeded(int $examVersionId): static
    {
        return $this->state([
            'state' => new Succeeded,
            'exam_version_id' => $examVersionId,
            'ai_model' => 'claude-sonnet-5-5',
            'input_tokens' => 48_000,
            'output_tokens' => 9_500,
        ]);
    }

    public function failed(string $reason = 'The AI response was not valid JSON.'): static
    {
        return $this->state(['state' => new Failed, 'failure_code' => ImportFailure::InvalidAiResponse, 'failure_reason' => $reason]);
    }
}
