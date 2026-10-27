<?php

declare(strict_types=1);

namespace App\Providers;

use App\Learner\Policies\LearnerOwnsRecord;
use Domain\Assessment\Grading\EssayGrader;
use Domain\Assessment\Models\WritingSubmission;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Support\Ai\ClaudeClient;
use Support\Ai\ClaudeEssayGrader;
use Support\Ai\MockEssayGrader;

/**
 * Wires the Assessment domain's grader to its adapter in Support, and its essays to the
 * ownership policy.
 */
final class AssessmentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // ADR-0008: tests, and any environment without an API key, use the mock.
        $this->app->bind(EssayGrader::class, function (): EssayGrader {
            $apiKey = Config::get('ai.api_key');

            if ($this->app->environment('testing') || ! is_string($apiKey) || $apiKey === '') {
                return new MockEssayGrader(resource_path('fixtures/ai/grade-task2.json'));
            }

            return new ClaudeEssayGrader(
                client: new ClaudeClient(
                    apiKey: $apiKey,
                    baseUrl: Config::string('ai.base_url'),
                    version: Config::string('ai.version'),
                    timeoutSeconds: Config::integer('ai.grade.timeout_seconds'),
                ),
                model: Config::string('ai.grade.model'),
                effort: Config::string('ai.grade.effort'),
                maxTokens: Config::integer('ai.grade.max_tokens'),
                prompt: Config::string('ai.grade.prompt'),
                fallbacks: Config::boolean('ai.fallbacks'),
            );
        });
    }

    public function boot(): void
    {
        Gate::policy(WritingSubmission::class, LearnerOwnsRecord::class);
    }
}
